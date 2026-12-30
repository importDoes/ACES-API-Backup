<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RouteAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private int $lrnCounter = 1;

    /**
     * Create a learner account and its required related records.
     */
    private function createLearner(): array
    {
        $now = now();

        $roleId = DB::table('roles')
            ->where('slug', 'student')
            ->value('id');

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

        $lrn = str_pad((string) $this->lrnCounter++, 12, '0', STR_PAD_LEFT);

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
            'name' => 'Test Learner',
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

    /**
     * Create both recommendation routes and the required scoring questions.
     *
     * Each route has one question for every scoring dimension.
     */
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
                'description' => $name . ' test route',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $questions = [];

        foreach ($routes as $code => $routeId) {
            foreach ($dimensions as $index => $dimension) {
                $questionId = DB::table('route_assessment_questions')->insertGetId([
                    'recommendation_route_id' => $routeId,
                    'dimension_code' => $dimension,
                    'question_text' => "{$code} {$dimension} test question",
                    'response_type' => 'agreement',
                    'is_required' => true,
                    'order_number' => $index + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $options = [];

                for ($score = 1; $score <= 5; $score++) {
                    $optionId = DB::table('route_assessment_options')->insertGetId([
                        'route_assessment_question_id' => $questionId,
                        'option_label' => "Option {$score}",
                        'score_value' => $score,
                        'order_number' => $score,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    $options[$score] = $optionId;
                }

                $questions[$code][] = [
                    'question_id' => $questionId,
                    'options' => $options,
                ];
            }
        }

        return $questions;
    }

    /**
     * Create an assessment session for a learner.
     */
    private function createSession(int $learnerId): int
    {
        return DB::table('route_assessment_sessions')->insertGetId([
            'learner_id' => $learnerId,
            'status' => 'in_progress',
            'started_at' => now(),
            'completed_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Build response payloads for all required questions.
     */
    private function buildResponses(array $questions, int $skillUpScore = 5, int $careerPathScore = 1): array
    {
        $responses = [];

        foreach ($questions as $code => $routeQuestions) {
            $score = $code === 'SKILLUP'
                ? $skillUpScore
                : $careerPathScore;

            foreach ($routeQuestions as $question) {
                $responses[] = [
                    'question_id' => $question['question_id'],
                    'option_id' => $question['options'][$score],
                ];
            }
        }

        return $responses;
    }

    public function test_learner_can_start_a_route_assessment(): void
    {
        $learner = $this->createLearner();

        $response = $this->actingAs($learner['user'], 'api')
            ->postJson('/api/route-assessment/sessions');

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('route_assessment_sessions', [
            'learner_id' => $learner['learner_id'],
            'status' => 'in_progress',
        ]);
    }

    public function test_learner_can_save_assessment_responses(): void
    {
        $learner = $this->createLearner();
        $sessionId = $this->createSession($learner['learner_id']);
        $questions = $this->createAssessmentQuestions();

        $responses = $this->buildResponses($questions);

        $response = $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/responses", [
                'responses' => $responses,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('responses_saved', count($responses));

        $this->assertDatabaseCount('route_assessment_responses', count($responses));
    }

    public function test_learner_cannot_save_responses_to_another_learners_session(): void
    {
        $owner = $this->createLearner();
        $otherLearner = $this->createLearner();

        $sessionId = $this->createSession($owner['learner_id']);
        $questions = $this->createAssessmentQuestions();

        $responses = $this->buildResponses($questions);

        $response = $this->actingAs($otherLearner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/responses", [
                'responses' => $responses,
            ]);

        $response->assertForbidden()
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('route_assessment_responses', 0);
    }

    public function test_learner_cannot_save_responses_to_a_completed_session(): void
    {
        $learner = $this->createLearner();
        $sessionId = $this->createSession($learner['learner_id']);
        $questions = $this->createAssessmentQuestions();

        DB::table('route_assessment_sessions')
            ->where('id', $sessionId)
            ->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

        $responses = $this->buildResponses($questions);

        $response = $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/responses", [
                'responses' => $responses,
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('route_assessment_responses', 0);
    }

    public function test_incomplete_assessment_cannot_be_evaluated(): void
    {
        $learner = $this->createLearner();
        $sessionId = $this->createSession($learner['learner_id']);

        $this->createAssessmentQuestions();

        $response = $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/evaluate");

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'The assessment is incomplete. Please answer all required questions.'
            );

        $this->assertDatabaseMissing('route_evaluations', [
            'route_assessment_session_id' => $sessionId,
        ]);

        $this->assertDatabaseHas('route_assessment_sessions', [
            'id' => $sessionId,
            'status' => 'in_progress',
        ]);
    }

    public function test_completed_responses_can_be_evaluated_and_generate_a_recommendation(): void
    {
        $learner = $this->createLearner();
        $sessionId = $this->createSession($learner['learner_id']);
        $questions = $this->createAssessmentQuestions();

        $responses = $this->buildResponses($questions, 5, 1);

        $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/responses", [
                'responses' => $responses,
            ])
            ->assertOk();

        $response = $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/evaluate");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.evaluation_status', 'recommended')
            ->assertJsonPath('data.skillup_score', '100.00')
            ->assertJsonPath('data.careerpath_score', '0.00');

        $this->assertDatabaseHas('route_assessment_sessions', [
            'id' => $sessionId,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('route_evaluations', [
            'route_assessment_session_id' => $sessionId,
            'evaluation_status' => 'recommended',
        ]);

        $this->assertDatabaseHas('route_recommendations', [
            'is_primary' => true,
            'rank' => 1,
        ]);

        $this->assertDatabaseCount('route_dimension_scores', 10);
        $this->assertDatabaseCount('route_recommendations', 2);
    }

    public function test_learner_cannot_retrieve_another_learners_result(): void
    {
        $owner = $this->createLearner();
        $otherLearner = $this->createLearner();

        $sessionId = $this->createSession($owner['learner_id']);

        $response = $this->actingAs($otherLearner['user'], 'api')
            ->getJson("/api/route-assessment/sessions/{$sessionId}/result");

        $response->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_scoring_configuration_failure_does_not_complete_assessment(): void
    {
        $learner = $this->createLearner();
        $sessionId = $this->createSession($learner['learner_id']);
        $questions = $this->createAssessmentQuestions();

        // Save all required responses.
        $responses = $this->buildResponses($questions, 5, 1);

        $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/responses", [
                'responses' => $responses,
            ])
            ->assertOk();

        // Simulate a configuration problem by deactivating CareerPath.
        DB::table('recommendation_routes')
            ->where('code', 'CAREERPATH')
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);

        // Attempt evaluation.
        $response = $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/evaluate");

        $response->assertInternalServerError()
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'The assessment could not be evaluated due to a system configuration issue. Please contact the guidance personnel.'
            );

        // The session must remain open.
        $this->assertDatabaseHas('route_assessment_sessions', [
            'id' => $sessionId,
            'status' => 'in_progress',
        ]);

        // No partial evaluation should be saved.
        $this->assertDatabaseMissing('route_evaluations', [
            'route_assessment_session_id' => $sessionId,
        ]);

        $this->assertDatabaseCount('route_dimension_scores', 0);
        $this->assertDatabaseCount('route_recommendations', 0);
    }

    public function test_completed_assessment_cannot_be_evaluated_again(): void
    {
        $learner = $this->createLearner();
        $sessionId = $this->createSession($learner['learner_id']);
        $questions = $this->createAssessmentQuestions();

        $responses = $this->buildResponses($questions, 5, 1);

        // Save all required responses.
        $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/responses", [
                'responses' => $responses,
            ])
            ->assertOk();

        // Perform the first evaluation.
        $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/evaluate")
            ->assertOk()
            ->assertJsonPath('success', true);

        // Attempt to evaluate the completed session again.
        $response = $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/evaluate");

        $response->assertUnprocessable()
        ->assertJsonPath(
            'message',
            'This assessment session cannot be submitted.'
        );

        // Verify that the original evaluation remains intact.
        $this->assertDatabaseHas('route_assessment_sessions', [
            'id' => $sessionId,
            'status' => 'completed',
        ]);

        $this->assertDatabaseCount('route_evaluations', 1);
        $this->assertDatabaseCount('route_dimension_scores', 10);
        $this->assertDatabaseCount('route_recommendations', 2);
    }


    public function test_evaluation_rejects_an_option_that_belongs_to_another_question(): void
    {
        $learner = $this->createLearner();
        $sessionId = $this->createSession($learner['learner_id']);
        $questions = $this->createAssessmentQuestions();

        // Save valid responses first.
        $responses = $this->buildResponses($questions, 5, 1);

        $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/responses", [
                'responses' => $responses,
            ])
            ->assertOk();

        // Corrupt one stored response by assigning an option
        // that belongs to a different question.
        $firstQuestion = $questions['SKILLUP'][0];
        $secondQuestion = $questions['SKILLUP'][1];

        DB::table('route_assessment_responses')
            ->where('route_assessment_session_id', $sessionId)
            ->where('route_assessment_question_id', $firstQuestion['question_id'])
            ->update([
                'route_assessment_option_id' => $secondQuestion['options'][5],
                'updated_at' => now(),
            ]);

        // Evaluation must reject the corrupted response.
        $response = $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/evaluate");

        $response->assertInternalServerError()
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'The assessment could not be evaluated due to a system configuration issue. Please contact the guidance personnel.'
            );

        // No partial evaluation should be committed.
        $this->assertDatabaseHas('route_assessment_sessions', [
            'id' => $sessionId,
            'status' => 'in_progress',
        ]);

        $this->assertDatabaseMissing('route_evaluations', [
            'route_assessment_session_id' => $sessionId,
        ]);

        $this->assertDatabaseCount('route_dimension_scores', 0);
        $this->assertDatabaseCount('route_recommendations', 0);
    }


    public function test_evaluation_rejects_scores_outside_the_one_to_five_scale(): void
    {
        $learner = $this->createLearner();
        $sessionId = $this->createSession($learner['learner_id']);
        $questions = $this->createAssessmentQuestions();

        // Save valid responses first.
        $responses = $this->buildResponses($questions, 5, 1);

        $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/responses", [
                'responses' => $responses,
            ])
            ->assertOk();

        // Change one selected option's score to an invalid value.
        $question = $questions['SKILLUP'][0];

        DB::table('route_assessment_options')
            ->where('id', $question['options'][5])
            ->update([
                'score_value' => 6,
                'updated_at' => now(),
            ]);

        // Evaluation must reject the invalid score.
        $response = $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/evaluate");

        $response->assertInternalServerError()
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'The assessment could not be evaluated due to a system configuration issue. Please contact the guidance personnel.'
            );

        // Verify that no partial evaluation was committed.
        $this->assertDatabaseHas('route_assessment_sessions', [
            'id' => $sessionId,
            'status' => 'in_progress',
        ]);

        $this->assertDatabaseMissing('route_evaluations', [
            'route_assessment_session_id' => $sessionId,
        ]);

        $this->assertDatabaseCount('route_dimension_scores', 0);
        $this->assertDatabaseCount('route_recommendations', 0);
    }


    public function test_evaluation_rejects_unsupported_response_types(): void
    {
        $learner = $this->createLearner();
        $sessionId = $this->createSession($learner['learner_id']);
        $questions = $this->createAssessmentQuestions();

        // Save valid responses first.
        $responses = $this->buildResponses($questions, 5, 1);

        $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/responses", [
                'responses' => $responses,
            ])
            ->assertOk();

        // Change one required question to an unsupported response type.
        $questionId = $questions['SKILLUP'][0]['question_id'];

        DB::table('route_assessment_questions')
            ->where('id', $questionId)
            ->update([
                'response_type' => 'text',
                'updated_at' => now(),
            ]);

        // Evaluation must reject the unsupported configuration.
        $response = $this->actingAs($learner['user'], 'api')
            ->postJson("/api/route-assessment/sessions/{$sessionId}/evaluate");

        $response->assertInternalServerError()
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'The assessment could not be evaluated due to a system configuration issue. Please contact the guidance personnel.'
            );

        // Verify that no partial evaluation was committed.
        $this->assertDatabaseHas('route_assessment_sessions', [
            'id' => $sessionId,
            'status' => 'in_progress',
        ]);

        $this->assertDatabaseMissing('route_evaluations', [
            'route_assessment_session_id' => $sessionId,
        ]);

        $this->assertDatabaseCount('route_dimension_scores', 0);
        $this->assertDatabaseCount('route_recommendations', 0);
    }

    public function test_retake_does_not_overwrite_earlier_attempt_or_scores(): void
    {
        $this->seed(\Database\Seeders\RecommendationRouteSeeder::class);
        $this->seed(\Database\Seeders\RouteAssessmentQuestionSeeder::class);
        $learnerData = $this->createLearner();
        $user = $learnerData['user'];
        $questions = \App\Models\RouteAssessmentQuestion::with('options')->orderBy('order_number')->get();

        // Attempt 1
        $s1 = $this->actingAs($user, 'api')->postJson('/api/route-assessment/sessions')->assertStatus(201)->json('data.id');
        $r1 = $questions->map(fn ($q) => [
            'question_id' => $q->id,
            'option_id' => ($q->dimension_code === 'R' ? $q->options->sortByDesc('score_value')->first() : $q->options->sortBy('score_value')->first())->id,
        ])->all();
        $this->actingAs($user, 'api')->postJson("/api/route-assessment/sessions/{$s1}/responses", ['responses' => $r1])->assertOk();
        $eval1 = $this->actingAs($user, 'api')->postJson("/api/route-assessment/sessions/{$s1}/evaluate")->assertOk()->json('data');

        // Attempt 2
        $s2 = $this->actingAs($user, 'api')->postJson('/api/route-assessment/sessions')->assertStatus(201)->json('data.id');
        $r2 = $questions->map(fn ($q) => [
            'question_id' => $q->id,
            'option_id' => ($q->dimension_code === 'A' ? $q->options->sortByDesc('score_value')->first() : $q->options->sortBy('score_value')->first())->id,
        ])->all();
        $this->actingAs($user, 'api')->postJson("/api/route-assessment/sessions/{$s2}/responses", ['responses' => $r2])->assertOk();
        $eval2 = $this->actingAs($user, 'api')->postJson("/api/route-assessment/sessions/{$s2}/evaluate")->assertOk()->json('data');

        $this->assertNotEquals($s1, $s2);
        $this->assertStringStartsWith('R', $eval1['riasec_profile']);
        $this->assertStringStartsWith('A', $eval2['riasec_profile']);

        // Attempt 1 remains unchanged
        $reloaded1 = $this->actingAs($user, 'api')->getJson("/api/route-assessment/sessions/{$s1}/result")->assertOk()->json('data');
        $this->assertEquals($eval1['riasec_profile'], $reloaded1['riasec_profile']);
    }
}
