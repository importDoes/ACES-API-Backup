<?php

namespace Tests\Feature\AI;

use App\Models\Learner;
use App\Models\OnetOccupation;
use App\Models\OnetOccupationTask;
use App\Models\RouteAssessmentOption;
use App\Models\RouteAssessmentQuestion;
use App\Models\RouteAssessmentResponse;
use App\Models\RouteAssessmentSession;
use App\Models\RouteEvaluationAIContent;
use App\Models\User;
use App\Services\AI\AIProviderInterface;
use App\Services\AI\Providers\GroqProvider;
use App\Services\RiasecScoringService;
use Database\Seeders\RecommendationRouteSeeder;
use Database\Seeders\RouteAssessmentQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RiasecAIIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function seedRiasecAndOccupation(): array
    {
        $this->seed(RecommendationRouteSeeder::class);
        $this->seed(RouteAssessmentQuestionSeeder::class);

        $occ = OnetOccupation::create([
            'onet_soc_code' => '17-2141.00',
            'title' => 'Mechanical Engineers',
            'description' => 'Perform engineering duties in planning and designing tools.',
            'riasec_r' => 6.80,
            'riasec_i' => 6.00,
            'riasec_a' => 1.50,
            'riasec_s' => 1.50,
            'riasec_e' => 4.00,
            'riasec_c' => 3.00,
            'first_high_point' => 1,
            'second_high_point' => 2,
            'third_high_point' => 5,
            'is_riasec_eligible' => true,
        ]);

        OnetOccupationTask::create([
            'onet_occupation_id' => $occ->id,
            'task_id' => 1,
            'task' => 'Read and interpret blueprints.',
            'task_type' => 'Core',
        ]);

        $user = User::create([
            'lrn' => '123456789012',
            'password_hash' => Hash::make('password123'),
        ]);

        $learner = Learner::create([
            'users_id' => $user->id,
            'lrn' => $user->lrn,
        ]);

        $session = RouteAssessmentSession::create([
            'learner_id' => $learner->id,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $questions = RouteAssessmentQuestion::whereIn('dimension_code', RiasecScoringService::DIMENSIONS)
            ->where('is_active', true)
            ->get();

        foreach ($questions as $q) {
            $score = match ($q->dimension_code) {
                'R' => 4,
                'I' => 3,
                'E' => 2,
                default => 1,
            };
            $opt = RouteAssessmentOption::where('route_assessment_question_id', $q->id)
                ->where('score_value', $score)
                ->firstOrFail();

            RouteAssessmentResponse::create([
                'route_assessment_session_id' => $session->id,
                'route_assessment_question_id' => $q->id,
                'route_assessment_option_id' => $opt->id,
            ]);
        }

        return [$user, $session];
    }

    public function test_riasec_evaluation_triggers_ai_without_legacy_route_or_roadmap(): void
    {
        [$user, $session] = $this->seedRiasecAndOccupation();

        $mockProvider = new class implements AIProviderInterface {
            public array $capturedContext = [];
            public function generate(array $context): array
            {
                $this->capturedContext = $context;
                return [
                    'explanation' => 'Your R-I-E profile shows strong hands-on and analytical interests.',
                    'occupation_explanations' => [
                        [
                            'onet_soc_code' => '17-2141.00',
                            'why_it_matches' => 'Matches your Realistic and Investigative strengths.',
                            'strongest_dimensions' => ['R', 'I'],
                        ],
                    ],
                    'provider' => 'groq',
                    'model' => 'openai/gpt-oss-20b',
                ];
            }
        };

        $this->app->instance(AIProviderInterface::class, $mockProvider);

        $response = $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/evaluate");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.riasec_profile', 'R-I-E')
            ->assertJsonPath('data.ai_content.explanation', 'Your R-I-E profile shows strong hands-on and analytical interests.')
            ->assertJsonPath('data.ai_content.occupation_explanations.0.onet_soc_code', '17-2141.00')
            ->assertJsonPath('data.matched_occupations.0.onet_soc_code', '17-2141.00');

        $this->assertEquals('R-I-E', $mockProvider->capturedContext['riasec_profile']);
        $this->assertCount(6, $mockProvider->capturedContext['dimension_scores']);
        $this->assertCount(1, $mockProvider->capturedContext['matched_occupations']);
    }

    public function test_ai_failure_does_not_prevent_riasec_results_or_matched_occupations(): void
    {
        [$user, $session] = $this->seedRiasecAndOccupation();

        $failingProvider = new class implements AIProviderInterface {
            public function generate(array $context): array
            {
                throw new \RuntimeException('Groq timeout');
            }
        };

        $this->app->instance(AIProviderInterface::class, $failingProvider);

        $response = $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/evaluate");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.riasec_profile', 'R-I-E')
            ->assertJsonPath('data.matched_occupations.0.onet_soc_code', '17-2141.00')
            ->assertJsonPath('data.ai_content.generation_status', 'failed');
    }

    public function test_groq_provider_handles_invalid_riasec_json_safely(): void
    {
        config(['services.groq.key' => 'test-key', 'services.groq.model' => 'openai/gpt-oss-20b']);

        Http::fake([
            '*' => Http::response([
                'choices' => [
                    ['message' => ['content' => '{"explanation":"Missing occupations"}']],
                ],
            ], 200),
        ]);

        $this->expectException(\RuntimeException::class);
        app(GroqProvider::class)->generate([
            'riasec_profile' => 'R-I-E',
            'dimension_scores' => [],
            'matched_occupations' => [],
        ]);
    }
}
