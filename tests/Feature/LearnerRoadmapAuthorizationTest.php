<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LearnerRoadmapAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function createLearnerWithRoadmap(string $lrn): array
    {
        $now = now();
        $role = DB::table('roles')
            ->where('slug', 'student')
            ->first();

        if (!$role) {
            $roleId = DB::table('roles')->insertGetId([
                'slug' => 'student',
                'name' => 'Student',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $roleId = $role->id;
        }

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

        $pathwayId = DB::table('career_pathways')->insertGetId([
            'code' => 'TEST_' . $lrn,
            'name' => 'Test Career Pathway',
            'description' => 'Test pathway',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $templateId = DB::table('roadmap_templates')->insertGetId([
            'career_pathway_id' => $pathwayId,
            'title' => 'Test Roadmap',
            'description' => 'Test roadmap description',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $sessionId = DB::table('assessment_sessions')->insertGetId([
            'learner_id' => $learnerId,
            'status' => 'completed',
            'started_at' => $now,
            'completed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $evaluationId = DB::table('evaluations')->insertGetId([
            'assessment_session_id' => $sessionId,
            'career_pathway_id' => $pathwayId,
            'overall_score' => 85,
            'evaluated_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $roadmapId = DB::table('learner_roadmaps')->insertGetId([
            'evaluation_id' => $evaluationId,
            'roadmap_template_id' => $templateId,
            'status' => 'active',
            'started_at' => $now->toDateString(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'user' => User::findOrFail($userId),
            'roadmap_id' => $roadmapId,
        ];
    }

    private function createRoadmapStep(int $roadmapId): int
    {
        $now = now();

        return DB::table('learner_roadmap_steps')->insertGetId([
            'learner_roadmap_id' => $roadmapId,
            'roadmap_step_id' => null,
            'title' => 'Complete Basic Training',
            'description' => 'Attend the required training.',
            'step_number' => 1,
            'status' => 'pending',
            'target_date' => null,
            'completed_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function createGuidanceUser(string $lrn): User
    {
        $now = now();

        $role = DB::table('roles')
            ->where('slug', 'guidance')
            ->first();

        if (!$role) {
            $roleId = DB::table('roles')->insertGetId([
                'slug' => 'guidance',
                'name' => 'Guidance Personnel',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $roleId = $role->id;
        }

        $addressId = DB::table('addresses')->insertGetId([
            'address_number' => '456',
            'street' => 'Guidance Street',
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
            'name' => 'Test Guidance Personnel',
            'email' => null,
            'age' => '30',
            'gender' => 'Male',
            'address_id' => $addressId,
            'birthdate' => '1996-01-01',
            'contact_number' => '09123456789',
            'parent_guardian_name' => 'Not Applicable',
            'guardian_contact_number' => 'Not Applicable',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return User::findOrFail($userId);
    }

    public function test_student_can_view_their_own_roadmap(): void
    {
        $student = $this->createLearnerWithRoadmap('100000000001');

        $this->actingAs($student['user'], 'api')
            ->getJson('/api/learner-roadmaps/' . $student['roadmap_id'])
            ->assertOk();
    }

    public function test_student_cannot_view_another_students_roadmap(): void
    {
        $studentOne = $this->createLearnerWithRoadmap('100000000002');
        $studentTwo = $this->createLearnerWithRoadmap('100000000003');

        $this->actingAs($studentOne['user'], 'api')
            ->getJson('/api/learner-roadmaps/' . $studentTwo['roadmap_id'])
            ->assertForbidden();
    }

    public function test_student_only_sees_their_own_roadmaps(): void
    {
        $studentOne = $this->createLearnerWithRoadmap('100000000004');
        $studentTwo = $this->createLearnerWithRoadmap('100000000005');

        $response = $this->actingAs($studentOne['user'], 'api')
            ->getJson('/api/learner-roadmaps');

        $response->assertOk();

        $response->assertJsonFragment([
            'id' => $studentOne['roadmap_id'],
        ]);

        $response->assertJsonMissing([
            'id' => $studentTwo['roadmap_id'],
        ]);
    }

    public function test_student_can_list_their_own_roadmap_steps(): void
    {
        $studentOne = $this->createLearnerWithRoadmap('100000000006');
        $studentTwo = $this->createLearnerWithRoadmap('100000000007');

        $stepOne = $this->createRoadmapStep($studentOne['roadmap_id']);
        $stepTwo = $this->createRoadmapStep($studentTwo['roadmap_id']);

        $response = $this->actingAs($studentOne['user'], 'api')
            ->getJson('/api/learner-roadmap-steps');

        $response->assertOk();

        $response->assertJsonFragment([
            'id' => $stepOne,
        ]);

        $response->assertJsonMissing([
            'id' => $stepTwo,
        ]);
    }

    public function test_student_cannot_view_another_students_roadmap_step(): void
    {
        $studentOne = $this->createLearnerWithRoadmap('100000000008');
        $studentTwo = $this->createLearnerWithRoadmap('100000000009');

        $stepId = $this->createRoadmapStep($studentTwo['roadmap_id']);

        $this->actingAs($studentOne['user'], 'api')
            ->getJson('/api/learner-roadmap-steps/' . $stepId)
            ->assertForbidden();
    }

    public function test_student_can_update_their_own_roadmap_step_progress(): void
    {
        $student = $this->createLearnerWithRoadmap('100000000010');

        $stepId = $this->createRoadmapStep($student['roadmap_id']);

        $this->actingAs($student['user'], 'api')
            ->patchJson('/api/learner-roadmap-steps/' . $stepId, [
                'status' => 'completed',
                'completed_at' => now()->toDateString(),
            ])
            ->assertOk();

        $this->assertDatabaseHas('learner_roadmap_steps', [
            'id' => $stepId,
            'status' => 'completed',
        ]);
    }

    public function test_student_cannot_create_roadmap_steps(): void
    {
        $student = $this->createLearnerWithRoadmap('100000000011');

        $this->actingAs($student['user'], 'api')
            ->postJson('/api/learner-roadmap-steps', [
                'learner_roadmap_id' => $student['roadmap_id'],
                'title' => 'Unauthorized Step',
                'step_number' => 2,
            ])
            ->assertForbidden();
    }

    public function test_student_cannot_modify_protected_roadmap_step_fields(): void
    {
        $student = $this->createLearnerWithRoadmap('100000000012');

        $stepId = $this->createRoadmapStep($student['roadmap_id']);

        $this->actingAs($student['user'], 'api')
            ->patchJson('/api/learner-roadmap-steps/' . $stepId, [
                'title' => 'Modified Title',
                'description' => 'Modified Description',
                'step_number' => 99,
                'status' => 'in_progress',
            ])
            ->assertOk();

        $this->assertDatabaseHas('learner_roadmap_steps', [
            'id' => $stepId,
            'title' => 'Complete Basic Training',
            'description' => 'Attend the required training.',
            'step_number' => 1,
            'status' => 'in_progress',
        ]);
    }

    public function test_student_cannot_delete_roadmap_steps(): void
    {
        $student = $this->createLearnerWithRoadmap('100000000013');

        $stepId = $this->createRoadmapStep($student['roadmap_id']);

        $this->actingAs($student['user'], 'api')
            ->deleteJson('/api/learner-roadmap-steps/' . $stepId)
            ->assertForbidden();

        $this->assertDatabaseHas('learner_roadmap_steps', [
            'id' => $stepId,
        ]);
    }

    public function test_guidance_personnel_can_manage_roadmap_steps(): void
    {
        $student = $this->createLearnerWithRoadmap('100000000014');
        $guidance = $this->createGuidanceUser('100000000015');

        $existingStepId = $this->createRoadmapStep(
            $student['roadmap_id']
        );

        // Guidance can view all roadmap steps.
        $this->actingAs($guidance, 'api')
            ->getJson('/api/learner-roadmap-steps')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $existingStepId,
            ]);

        // Guidance can view an individual step.
        $this->getJson(
            '/api/learner-roadmap-steps/' . $existingStepId
        )->assertOk();

        // Guidance can create a roadmap step.
        $createResponse = $this->postJson('/api/learner-roadmap-steps', [
            'learner_roadmap_id' => $student['roadmap_id'],
            'title' => 'Guidance Created Step',
            'description' => 'Created by guidance personnel.',
            'step_number' => 2,
            'status' => 'pending',
        ]);

        $createResponse->assertCreated();

        $createdStepId = $createResponse->json('data.id');

        $this->assertDatabaseHas('learner_roadmap_steps', [
            'id' => $createdStepId,
            'title' => 'Guidance Created Step',
        ]);

        // Guidance can update roadmap step details.
        $this->patchJson(
            '/api/learner-roadmap-steps/' . $existingStepId,
            [
                'title' => 'Updated by Guidance',
                'step_number' => 5,
            ]
        )->assertOk();

        $this->assertDatabaseHas('learner_roadmap_steps', [
            'id' => $existingStepId,
            'title' => 'Updated by Guidance',
            'step_number' => 5,
        ]);

        // Guidance can delete roadmap steps.
        $this->deleteJson(
            '/api/learner-roadmap-steps/' . $createdStepId
        )->assertOk();

        $this->assertDatabaseMissing('learner_roadmap_steps', [
            'id' => $createdStepId,
        ]);
    }
}
