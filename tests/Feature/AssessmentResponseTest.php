<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssessmentResponseTest extends TestCase
{
    use RefreshDatabase;

    private function createLearner(
        string $lrn,
        string $sessionStatus = 'in_progress'
    ): array {
        $now = now();

        $role = DB::table('roles')
            ->where('slug', 'student')
            ->first();

        $roleId = $role
            ? $role->id
            : DB::table('roles')->insertGetId([
                'slug' => 'student',
                'name' => 'Student',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        $addressId = DB::table('addresses')->insertGetId([
            'address_number' => '123',
            'street' => 'Test Street',
            'barangay' => 'Test Barangay',
            'district' => 'District 1',
            'municipality' => 'Test Municipality',
            'city' => 'Manila',
            'province' => 'Metro Manila',
            'zip_code' => '1000',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $userId = DB::table('users')->insertGetId([
            'lrn' => $lrn,
            'password_hash' => bcrypt('password'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('user_details')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
            'name' => 'Test Student',
            'email' => null,
            'age' => '20',
            'gender' => 'Male',
            'address_id' => $addressId,
            'birthdate' => '2006-01-01',
            'contact_number' => '09123456789',
            'parent_guardian_name' => 'Test Guardian',
            'guardian_contact_number' => '09123456780',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $learnerId = DB::table('learners')->insertGetId([
            'users_id' => $userId,
            'lrn' => $lrn,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $sessionId = DB::table('assessment_sessions')->insertGetId([
            'learner_id' => $learnerId,
            'status' => $sessionStatus,
            'started_at' => $now,
            'completed_at' => $sessionStatus === 'completed' ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'user' => User::findOrFail($userId),
            'learner_id' => $learnerId,
            'session_id' => $sessionId,
        ];
    }

    private function createQuestion(): array
    {
        $now = now();

        $dimensionId = DB::table('assessment_dimensions')->insertGetId([
            'name' => 'Test Dimension ' . (DB::table('assessment_dimensions')->count() + 1),
            'description' => 'Test assessment dimension',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $indicatorId = DB::table('indicators')->insertGetId([
            'assessment_dimension_id' => $dimensionId,
            'name' => 'Test Indicator',
            'description' => 'Test assessment indicator',
            'weight' => 10,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $questionId = DB::table('assessment_questions')->insertGetId([
            'indicators_id' => $indicatorId,
            'question_text' => 'Which activity do you prefer?',
            'question_type' => 'multiple_choice',
            'is_required' => true,
            'order_number' => 1,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $optionOneId = DB::table('assessment_options')->insertGetId([
            'assessment_question_id' => $questionId,
            'option_text' => 'Option One',
            'score_value' => 1,
            'order_number' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $optionTwoId = DB::table('assessment_options')->insertGetId([
            'assessment_question_id' => $questionId,
            'option_text' => 'Option Two',
            'score_value' => 2,
            'order_number' => 2,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'question_id' => $questionId,
            'option_one_id' => $optionOneId,
            'option_two_id' => $optionTwoId,
        ];
    }

    private function createResponse(
        int $sessionId,
        int $questionId,
        ?int $optionId
    ): int {
        $now = now();

        return DB::table('assessment_responses')->insertGetId([
            'assessment_session_id' => $sessionId,
            'assessment_question_id' => $questionId,
            'assessment_option_id' => $optionId,
            'answer_text' => null,
            'numeric_answer' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_student_can_save_response_to_own_assessment_session(): void
    {
        $student = $this->createLearner('100000000001');
        $question = $this->createQuestion();

        $this->actingAs($student['user'], 'api')
            ->postJson('/api/assessment-responses', [
                'assessment_session_id' => $student['session_id'],
                'assessment_question_id' => $question['question_id'],
                'assessment_option_id' => $question['option_one_id'],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('assessment_responses', [
            'assessment_session_id' => $student['session_id'],
            'assessment_question_id' => $question['question_id'],
            'assessment_option_id' => $question['option_one_id'],
        ]);
    }

    public function test_store_updates_existing_response_instead_of_creating_duplicate(): void
    {
        $student = $this->createLearner('100000000002');
        $question = $this->createQuestion();

        $payload = [
            'assessment_session_id' => $student['session_id'],
            'assessment_question_id' => $question['question_id'],
            'assessment_option_id' => $question['option_one_id'],
        ];

        $this->actingAs($student['user'], 'api')
            ->postJson('/api/assessment-responses', $payload)
            ->assertOk();

        $this->actingAs($student['user'], 'api')
            ->postJson('/api/assessment-responses', [
                ...$payload,
                'assessment_option_id' => $question['option_two_id'],
            ])
            ->assertOk();

        $this->assertDatabaseCount('assessment_responses', 1);

        $this->assertDatabaseHas('assessment_responses', [
            'assessment_session_id' => $student['session_id'],
            'assessment_question_id' => $question['question_id'],
            'assessment_option_id' => $question['option_two_id'],
        ]);
    }

    public function test_student_cannot_save_response_to_another_students_session(): void
    {
        $studentOne = $this->createLearner('100000000003');
        $studentTwo = $this->createLearner('100000000004');
        $question = $this->createQuestion();

        $this->actingAs($studentOne['user'], 'api')
            ->postJson('/api/assessment-responses', [
                'assessment_session_id' => $studentTwo['session_id'],
                'assessment_question_id' => $question['question_id'],
                'assessment_option_id' => $question['option_one_id'],
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('assessment_responses', 0);
    }

    public function test_student_only_sees_their_own_assessment_responses(): void
    {
        $studentOne = $this->createLearner('100000000005');
        $studentTwo = $this->createLearner('100000000006');
        $question = $this->createQuestion();

        $ownResponseId = $this->createResponse(
            $studentOne['session_id'],
            $question['question_id'],
            $question['option_one_id']
        );

        $otherResponseId = $this->createResponse(
            $studentTwo['session_id'],
            $question['question_id'],
            $question['option_two_id']
        );

        $response = $this->actingAs($studentOne['user'], 'api')
            ->getJson('/api/assessment-responses');

        $response->assertOk();

        $response->assertJsonFragment([
            'id' => $ownResponseId,
        ]);

        $response->assertJsonMissing([
            'id' => $otherResponseId,
        ]);
    }

    public function test_student_cannot_view_another_students_response(): void
    {
        $studentOne = $this->createLearner('100000000007');
        $studentTwo = $this->createLearner('100000000008');
        $question = $this->createQuestion();

        $responseId = $this->createResponse(
            $studentTwo['session_id'],
            $question['question_id'],
            $question['option_one_id']
        );

        $this->actingAs($studentOne['user'], 'api')
            ->getJson('/api/assessment-responses/' . $responseId)
            ->assertForbidden();
    }

    public function test_student_cannot_update_another_students_response(): void
    {
        $studentOne = $this->createLearner('100000000009');
        $studentTwo = $this->createLearner('100000000010');
        $question = $this->createQuestion();

        $responseId = $this->createResponse(
            $studentTwo['session_id'],
            $question['question_id'],
            $question['option_one_id']
        );

        $this->actingAs($studentOne['user'], 'api')
            ->putJson('/api/assessment-responses/' . $responseId, [
                'assessment_option_id' => $question['option_two_id'],
            ])
            ->assertForbidden();
    }

    public function test_student_cannot_delete_another_students_response(): void
    {
        $studentOne = $this->createLearner('100000000011');
        $studentTwo = $this->createLearner('100000000012');
        $question = $this->createQuestion();

        $responseId = $this->createResponse(
            $studentTwo['session_id'],
            $question['question_id'],
            $question['option_one_id']
        );

        $this->actingAs($studentOne['user'], 'api')
            ->deleteJson('/api/assessment-responses/' . $responseId)
            ->assertForbidden();

        $this->assertDatabaseHas('assessment_responses', [
            'id' => $responseId,
        ]);
    }

    public function test_student_cannot_select_option_from_another_question(): void
    {
        $student = $this->createLearner('100000000013');
        $questionOne = $this->createQuestion();
        $questionTwo = $this->createQuestion();

        $this->actingAs($student['user'], 'api')
            ->postJson('/api/assessment-responses', [
                'assessment_session_id' => $student['session_id'],
                'assessment_question_id' => $questionOne['question_id'],
                'assessment_option_id' => $questionTwo['option_one_id'],
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('assessment_responses', 0);
    }

    public function test_student_cannot_save_response_to_completed_session(): void
    {
        $student = $this->createLearner(
            '100000000014',
            'completed'
        );

        $question = $this->createQuestion();

        $this->actingAs($student['user'], 'api')
            ->postJson('/api/assessment-responses', [
                'assessment_session_id' => $student['session_id'],
                'assessment_question_id' => $question['question_id'],
                'assessment_option_id' => $question['option_one_id'],
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('assessment_responses', 0);
    }

    public function test_student_cannot_update_response_after_session_is_completed(): void
    {
        $student = $this->createLearner(
            '100000000015',
            'completed'
        );

        $question = $this->createQuestion();

        $responseId = $this->createResponse(
            $student['session_id'],
            $question['question_id'],
            $question['option_one_id']
        );

        $this->actingAs($student['user'], 'api')
            ->putJson('/api/assessment-responses/' . $responseId, [
                'assessment_option_id' => $question['option_two_id'],
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('assessment_responses', [
            'id' => $responseId,
            'assessment_option_id' => $question['option_one_id'],
        ]);
    }

    public function test_student_cannot_delete_response_after_session_is_completed(): void
    {
        $student = $this->createLearner(
            '100000000016',
            'completed'
        );

        $question = $this->createQuestion();

        $responseId = $this->createResponse(
            $student['session_id'],
            $question['question_id'],
            $question['option_one_id']
        );

        $this->actingAs($student['user'], 'api')
            ->deleteJson('/api/assessment-responses/' . $responseId)
            ->assertStatus(409);

        $this->assertDatabaseHas('assessment_responses', [
            'id' => $responseId,
        ]);
    }
}
