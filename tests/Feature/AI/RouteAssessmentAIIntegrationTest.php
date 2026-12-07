<?php

namespace Tests\Feature\AI;

use App\Models\User;
use Database\Seeders\RoadmapTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RouteAssessmentAIIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createLearner(): array
    {
        $now = now();

        $roleId = DB::table('roles')->where('slug', 'student')->value('id');

        if (!$roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'slug' => 'student',
                'name' => 'Student',
                'description' => 'Student role',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $addressId = DB::table('addresses')->insertGetId([
            'address_number' => '123',
            'street' => 'Test Street',
            'barangay' => 'Test Barangay',
            'district' => 'Test District',
            'municipality' => 'Test Municipality',
            'city' => 'Manila',
            'province' => 'Metro Manila',
            'zip_code' => '1000',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $lrn = '000000000001';

        $userId = DB::table('users')->insertGetId([
            'lrn' => $lrn,
            'email' => null,
            'password_hash' => Hash::make('password'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('user_details')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
            'name' => 'AI Test Learner',
            'email' => null,
            'age' => '20',
            'gender' => 'Male',
            'address_id' => $addressId,
            'birthdate' => '2006-01-01',
            'contact_number' => '09123456789',
            'parent_guardian_name' => 'Test Guardian',
            'guardian_contact_number' => '09987654321',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $learnerId = DB::table('learners')->insertGetId([
            'users_id' => $userId,
            'lrn' => $lrn,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'user' => User::findOrFail($userId),
            'learner_id' => $learnerId,
        ];
    }

    private function createAssessmentQuestions(): array
    {
        $now = now();

        $dimensions = [
            'INTEREST',
            'SKILLS',
            'EDUCATION',
            'EXPERIENCE',
            'READINESS',
        ];

        $routes = [];

        foreach ([
            'SKILLUP' => 'SkillUp Path',
            'CAREERPATH' => 'CareerPath',
        ] as $code => $name) {
            $routes[$code] = DB::table('recommendation_routes')->insertGetId([
                'code' => $code,
                'name' => $name,
                'description' => "{$name} test route",
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $questions = [];

        foreach ($routes as $code => $routeId) {
            foreach ($dimensions as $index => $dimension) {
                $questionId = DB::table('route_assessment_questions')
                    ->insertGetId([
                        'recommendation_route_id' => $routeId,
                        'dimension_code' => $dimension,
                        'question_text' => "{$code} {$dimension} question",
                        'response_type' => 'agreement',
                        'is_required' => true,
                        'order_number' => $index + 1,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                $options = [];

                for ($score = 1; $score <= 5; $score++) {
                    $options[$score] = DB::table('route_assessment_options')
                        ->insertGetId([
                            'route_assessment_question_id' => $questionId,
                            'option_label' => "Option {$score}",
                            'score_value' => $score,
                            'order_number' => $score,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                }

                $questions[$code][] = [
                    'question_id' => $questionId,
                    'options' => $options,
                ];
            }
        }

        return $questions;
    }

    private function evaluateLearner(): array
    {
        $learner = $this->createLearner();

        $questions = $this->createAssessmentQuestions();

        // Create the actual roadmap templates and steps.
        (new RoadmapTemplateSeeder())->run();

        $sessionId = DB::table('route_assessment_sessions')->insertGetId([
            'learner_id' => $learner['learner_id'],
            'status' => 'in_progress',
            'started_at' => now(),
            'completed_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $responses = [];

        foreach ($questions as $code => $routeQuestions) {
            // SkillUp receives 5; CareerPath receives 1.
            $score = $code === 'SKILLUP' ? 5 : 1;

            foreach ($routeQuestions as $question) {
                $responses[] = [
                    'question_id' => $question['question_id'],
                    'option_id' => $question['options'][$score],
                ];
            }
        }

        $this->actingAs($learner['user'], 'api')
            ->postJson(
                "/api/route-assessment/sessions/{$sessionId}/responses",
                ['responses' => $responses]
            )
            ->assertOk();

        $response = $this->actingAs($learner['user'], 'api')
            ->postJson(
                "/api/route-assessment/sessions/{$sessionId}/evaluate"
            );

        return [
            'response' => $response,
            'session_id' => $sessionId,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.ai_provider' => 'groq',
            'services.groq.key' => 'test-groq-api-key',
            'services.groq.model' => 'openai/gpt-oss-20b',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
            'services.groq.timeout' => 30,
        ]);
    }

    public function test_ai_recommendation_is_generated_and_saved_after_evaluation(): void
    {

        Http::fake([
            '*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'role' => 'assistant',
                            'content' => json_encode([
                                'explanation' => 'Your assessment indicates a stronger alignment with technical-vocational training.',
                                'roadmap_suggestions' => [
                                    'Explore relevant TESDA qualifications.',
                                    'Compare training requirements.',
                                    'Prepare your enrollment documents.',
                                ],
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);


        $result = $this->evaluateLearner();

        $result['response']
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.evaluation_status', 'recommended')
            ->assertJsonPath('data.skillup_score', '100.00')
            ->assertJsonPath('data.careerpath_score', '0.00');

        $evaluation = DB::table('route_evaluations')
            ->where('route_assessment_session_id', $result['session_id'])
            ->first();

        $this->assertNotNull($evaluation);

        $this->assertDatabaseHas('route_evaluation_ai_contents', [
            'route_evaluation_id' => $evaluation->id,
            'provider' => 'groq',
            'model' => 'openai/gpt-oss-20b',
            'generation_status' => 'completed',
            'explanation' => 'Your assessment indicates a stronger alignment with technical-vocational training.',
        ]);

        $aiContent = DB::table('route_evaluation_ai_contents')
            ->where('route_evaluation_id', $evaluation->id)
            ->first();

        $suggestions = json_decode(
            $aiContent->roadmap_suggestions,
            true
        );

        $this->assertCount(3, $suggestions);

        // AI must not alter the deterministic recommendation.
        $this->assertDatabaseHas('route_evaluations', [
            'id' => $evaluation->id,
            'recommended_route_id' => DB::table('recommendation_routes')
                ->where('code', 'SKILLUP')
                ->value('id'),
            'skillup_score' => 100,
            'careerpath_score' => 0,
            'evaluation_status' => 'recommended',
        ]);

        // The actual roadmap must still be generated.
        $this->assertDatabaseHas('learner_roadmaps', [
            'route_evaluation_id' => $evaluation->id,
            'status' => 'active',
        ]);

        $roadmap = DB::table('learner_roadmaps')
            ->where('route_evaluation_id', $evaluation->id)
            ->first();

        $this->assertSame(
            6,
            DB::table('learner_roadmap_steps')
                ->where('learner_roadmap_id', $roadmap->id)
                ->count()
        );

        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), '/chat/completions')
                && $request->hasHeader(
                    'Authorization',
                    'Bearer test-groq-api-key'
                )
                && $request->hasHeader('Content-Type', 'application/json')
                && $request['model'] === 'openai/gpt-oss-20b';
        });
    }

    public function test_ai_failure_does_not_interrupt_evaluation_or_roadmap_generation(): void
    {
        Http::fake([
            '*' => Http::response([
                'error' => [
                    'message' => 'Simulated Groq failure.',
                ],
            ], 500),
        ]);

        $result = $this->evaluateLearner();

        $result['response']
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.evaluation_status', 'recommended')
            ->assertJsonPath('data.skillup_score', '100.00')
            ->assertJsonPath('data.careerpath_score', '0.00');

        $evaluation = DB::table('route_evaluations')
            ->where('route_assessment_session_id', $result['session_id'])
            ->first();

        $this->assertNotNull($evaluation);

        $this->assertDatabaseHas('route_assessment_sessions', [
            'id' => $result['session_id'],
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('route_evaluations', [
            'id' => $evaluation->id,
            'evaluation_status' => 'recommended',
            'skillup_score' => 100,
            'careerpath_score' => 0,
        ]);

        $this->assertDatabaseHas('route_evaluation_ai_contents', [
            'route_evaluation_id' => $evaluation->id,
            'provider' => 'groq',
            'generation_status' => 'failed',
        ]);

        $this->assertDatabaseHas('learner_roadmaps', [
            'route_evaluation_id' => $evaluation->id,
            'status' => 'active',
        ]);

        $roadmap = DB::table('learner_roadmaps')
            ->where('route_evaluation_id', $evaluation->id)
            ->first();

        $this->assertNotNull($roadmap);

        $this->assertSame(
            6,
            DB::table('learner_roadmap_steps')
                ->where('learner_roadmap_id', $roadmap->id)
                ->count()
        );
    }
}
