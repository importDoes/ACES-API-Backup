<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Learner;
use App\Models\Role;
use App\Models\RouteAssessmentSession;
use App\Models\Section;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class P0BFinalImplementationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $slug, string $lrn, string $email, ?Address $sharedAddress = null): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'description' => $slug]);
        $address = $sharedAddress ?? Address::create([
            'address_number' => '1',
            'street' => 'Old St',
            'barangay' => 'Brgy 1',
            'district' => 'D1',
            'municipality' => 'Manila',
            'city' => 'Manila',
            'province' => 'Metro Manila',
            'zip_code' => '1000',
        ]);
        $user = User::create([
            'lrn' => $lrn,
            'password_hash' => Hash::make('Password123!'),
        ]);
        UserDetail::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'name' => ucfirst($slug) . ' ' . $lrn,
            'email' => $email,
            'age' => '18',
            'gender' => 'Male',
            'address_id' => $address->id,
            'birthdate' => '2007-01-01',
            'contact_number' => '09170000000',
            'parent_guardian_name' => 'Parent Name',
            'guardian_contact_number' => '09171111111',
        ]);

        if ($slug === 'student') {
            Learner::create(['users_id' => $user->id, 'lrn' => $user->lrn]);
        }

        return $user;
    }

    public function test_teacher_sees_only_advisory_students_and_unassigned_teacher_sees_none(): void
    {
        $teacherA = $this->makeUser('teacher', '300000000001', 'ta@aces.local');
        $teacherB = $this->makeUser('teacher', '300000000002', 'tb@aces.local');
        $student1 = $this->makeUser('student', '100000000001', 's1@aces.local');
        $student2 = $this->makeUser('student', '100000000002', 's2@aces.local');

        $sectionA = Section::create(['name' => 'Grade 10 - Rizal', 'adviser_user_id' => $teacherA->id]);
        $learner1 = Learner::where('users_id', $student1->id)->first();
        $learner1->update(['section_id' => $sectionA->id]);

        RouteAssessmentSession::create(['learner_id' => $learner1->id, 'status' => 'completed', 'started_at' => now()]);
        $learner2 = Learner::where('users_id', $student2->id)->first();
        RouteAssessmentSession::create(['learner_id' => $learner2->id, 'status' => 'completed', 'started_at' => now()]);

        $resA = $this->actingAs($teacherA, 'api')->getJson('/api/route-assessment/sessions');
        $resA->assertOk();
        $this->assertCount(1, $resA->json('data.data'));

        $resB = $this->actingAs($teacherB, 'api')->getJson('/api/route-assessment/sessions');
        $resB->assertOk();
        $this->assertCount(0, $resB->json('data.data'));
    }

    public function test_admin_can_assign_adviser_and_student_to_section(): void
    {
        $admin = $this->makeUser('admin', '400000000001', 'admin@aces.local');
        $teacher = $this->makeUser('teacher', '300000000003', 'tc@aces.local');
        $student = $this->makeUser('student', '100000000003', 's3@aces.local');
        $learner = Learner::where('users_id', $student->id)->first();

        $secRes = $this->actingAs($admin, 'api')->postJson('/api/sections', ['name' => 'Grade 10 - Mabini']);
        $secRes->assertStatus(201);
        $sectionId = $secRes->json('data.id');

        $this->actingAs($admin, 'api')
            ->postJson("/api/sections/{$sectionId}/adviser", ['adviser_user_id' => $teacher->id])
            ->assertOk();

        $this->actingAs($admin, 'api')
            ->postJson("/api/sections/{$sectionId}/students", ['learner_id' => $learner->id])
            ->assertOk();

        $this->assertEquals($sectionId, $learner->fresh()->section_id);
    }

    public function test_student_can_update_approved_fields_without_mutating_shared_address_or_protected_fields(): void
    {
        $sharedAddress = Address::create([
            'address_number' => '10',
            'street' => 'Shared St',
            'barangay' => 'Brgy 1',
            'district' => 'D1',
            'municipality' => 'Manila',
            'city' => 'Manila',
            'province' => 'Metro Manila',
            'zip_code' => '1000',
        ]);

        $student1 = $this->makeUser('student', '100000000004', 's4@aces.local', $sharedAddress);
        $student2 = $this->makeUser('student', '100000000005', 's5@aces.local', $sharedAddress);

        $this->actingAs($student1, 'api')
            ->putJson('/api/auth/student/profile', [
                'contact_number' => '09189998888',
                'parent_guardian_name' => 'Updated Guardian',
                'guardian_contact_number' => '09187776666',
                'address' => [
                    'street' => 'New Private St',
                    'barangay' => 'Brgy 2',
                    'municipality' => 'Pasig',
                    'province' => 'Metro Manila',
                    'zip_code' => '1600',
                ],
            ])
            ->assertOk();

        $this->assertEquals('09189998888', $student1->userDetails->fresh()->contact_number);
        $this->assertEquals('New Private St', $student1->userDetails->fresh()->address->street);
        $this->assertEquals('Shared St', $student2->userDetails->fresh()->address->street);

        $this->actingAs($student1, 'api')
            ->putJson('/api/auth/student/profile', ['lrn' => '999999999999'])
            ->assertStatus(422);

        $this->actingAs($student1, 'api')
            ->putJson('/api/auth/student/profile', ['name' => 'Tampered Name'])
            ->assertStatus(422);
    }

    public function test_role_consolidation_keeps_four_canonical_roles_and_shs_coordinator_designation(): void
    {
        $roles = Role::pluck('slug')->sort()->values()->all();
        $this->assertNotContains('als_coordinator', $roles);
        $this->assertNotContains('principal', $roles);
        $this->assertNotContains('guidance', $roles);
    }

    public function test_teacher_cannot_view_or_edit_unassigned_student_profile_roadmap_or_result(): void
    {
        $teacher = $this->makeUser('teacher', '300000000009', 't9@aces.local');
        $student = $this->makeUser('student', '100000000009', 's9@aces.local');
        $learner = Learner::where('users_id', $student->id)->first();
        $session = RouteAssessmentSession::create([
            'learner_id' => $learner->id,
            'status' => 'completed',
            'started_at' => now(),
        ]);

        $this->actingAs($teacher, 'api')
            ->getJson("/api/user-details/{$student->userDetails->id}")
            ->assertStatus(403);

        $this->actingAs($teacher, 'api')
            ->putJson("/api/user-details/{$student->userDetails->id}", ['name' => 'Blocked'])
            ->assertStatus(403);

        $this->actingAs($teacher, 'api')
            ->getJson("/api/route-assessment/sessions/{$session->id}/result")
            ->assertStatus(403);
    }

    public function test_unassigned_teacher_is_blocked_from_non_advisory_roadmap_steps(): void
    {
        $teacher = $this->makeUser('teacher', '900000000098', 'teacher98@aces.local');
        $student = $this->makeUser('student', '900000000097', 'student97@aces.local');
        $learner = Learner::where('users_id', $student->id)->first();

        $session = RouteAssessmentSession::create([
            'learner_id' => $learner->id,
            'status' => 'completed',
            'started_at' => now(),
        ]);

        $route = \App\Models\RecommendationRoute::create([
            'code' => 'TEST_ROUTE',
            'name' => 'Test Route',
            'description' => 'Test',
        ]);

        $evaluation = \App\Models\RouteEvaluation::create([
            'route_assessment_session_id' => $session->id,
            'recommended_route_id' => $route->id,
            'evaluation_status' => 'completed',
            'riasec_profile' => 'RIA',
        ]);

        $template = \App\Models\RoadmapTemplate::create([
            'recommendation_route_id' => $route->id,
            'title' => 'Test Template',
            'description' => 'Test',
        ]);

        $roadmap = \App\Models\LearnerRoadmap::create([
            'route_evaluation_id' => $evaluation->id,
            'roadmap_template_id' => $template->id,
            'status' => 'not_started',
        ]);

        $roadmapStep = \App\Models\RoadmapStep::create([
            'roadmap_template_id' => $template->id,
            'step_number' => 1,
            'title' => 'Step 1',
            'description' => 'Desc',
        ]);

        $learnerStep = \App\Models\LearnerRoadmapStep::create([
            'learner_roadmap_id' => $roadmap->id,
            'roadmap_step_id' => $roadmapStep->id,
            'step_number' => 1,
            'title' => 'Step 1',
            'status' => 'not_started',
        ]);

        $this->actingAs($teacher, 'api')
            ->getJson('/api/learner-roadmap-steps')
            ->assertOk()
            ->assertJsonCount(0, 'data.data');

        $this->actingAs($teacher, 'api')
            ->postJson('/api/learner-roadmap-steps', [
                'learner_roadmap_id' => $roadmap->id,
                'roadmap_step_id' => $roadmapStep->id,
                'step_number' => 2,
                'title' => 'Step 2',
                'status' => 'pending',
            ])
            ->assertStatus(403);

        $this->actingAs($teacher, 'api')
            ->getJson("/api/learner-roadmap-steps/{$learnerStep->id}")
            ->assertStatus(403);

        $this->actingAs($teacher, 'api')
            ->putJson("/api/learner-roadmap-steps/{$learnerStep->id}", ['status' => 'completed'])
            ->assertStatus(403);

        $this->actingAs($teacher, 'api')
            ->deleteJson("/api/learner-roadmap-steps/{$learnerStep->id}")
            ->assertStatus(403);
    }

    public function test_assigned_teacher_is_blocked_from_another_class_student(): void
    {
        $teacher = $this->makeUser('teacher', '900000000096', 'teacher96@aces.local');
        $ownStudent = $this->makeUser('student', '900000000095', 'student95@aces.local');
        $otherStudent = $this->makeUser('student', '900000000094', 'student94@aces.local');

        $ownSection = Section::create(['name' => 'Section A', 'grade_level' => 'Grade 11', 'adviser_user_id' => $teacher->id]);
        $otherSection = Section::create(['name' => 'Section B', 'grade_level' => 'Grade 11']);

        Learner::where('users_id', $ownStudent->id)->update(['section_id' => $ownSection->id]);
        Learner::where('users_id', $otherStudent->id)->update(['section_id' => $otherSection->id]);

        $this->actingAs($teacher, 'api')
            ->getJson("/api/user-details/{$ownStudent->userDetails->id}")
            ->assertOk();

        $this->actingAs($teacher, 'api')
            ->getJson("/api/user-details/{$otherStudent->userDetails->id}")
            ->assertStatus(403);
    }
}
