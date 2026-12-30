<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Learner;
use App\Models\Role;
use App\Models\RouteAssessmentSession;
use App\Models\RouteEvaluation;
use App\Models\Section;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class P1DAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $slug, string $lrn, string $email): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'description' => $slug]);
        $address = Address::create([
            'address_number' => '1',
            'street' => 'Main St',
            'barangay' => 'Brgy 1',
            'district' => 'D1',
            'municipality' => 'Manila',
            'city' => 'Manila',
            'province' => 'Metro Manila',
            'zip_code' => '1000',
        ]);
        $user = User::create(['lrn' => $lrn, 'password_hash' => Hash::make('Password123!')]);
        UserDetail::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'name' => ucfirst($slug) . ' ' . $lrn,
            'email' => $email,
            'age' => '20',
            'gender' => 'Male',
            'address_id' => $address->id,
            'birthdate' => '2005-01-01',
            'contact_number' => '09170000000',
        ]);
        if ($slug === 'student') {
            Learner::create(['users_id' => $user->id, 'lrn' => $user->lrn]);
        }
        return $user;
    }

    public function test_analytics_summary_respects_role_and_advisory_scope(): void
    {
        $admin = $this->makeUser('admin', '400000000001', 'admin@aces.local');
        $teacherA = $this->makeUser('teacher', '300000000001', 'ta@aces.local');
        $teacherB = $this->makeUser('teacher', '300000000002', 'tb@aces.local');
        $student1 = $this->makeUser('student', '100000000001', 's1@aces.local');
        $student2 = $this->makeUser('student', '100000000002', 's2@aces.local');

        $sectionA = Section::create(['name' => 'Section A', 'adviser_user_id' => $teacherA->id]);
        $learner1 = Learner::where('users_id', $student1->id)->first();
        $learner1->update(['section_id' => $sectionA->id]);
        $learner2 = Learner::where('users_id', $student2->id)->first();

        $s1 = RouteAssessmentSession::create(['learner_id' => $learner1->id, 'status' => 'completed', 'started_at' => now()]);
        RouteEvaluation::create(['route_assessment_session_id' => $s1->id, 'evaluation_status' => 'completed', 'riasec_profile' => 'R-I-E']);

        RouteAssessmentSession::create(['learner_id' => $learner2->id, 'status' => 'in_progress', 'started_at' => now()]);

        // Admin sees school-wide stats
        $this->actingAs($admin, 'api')->getJson('/api/analytics/summary')
            ->assertOk()
            ->assertJsonPath('data.total_students', 2)
            ->assertJsonPath('data.completed_assessments', 1)
            ->assertJsonPath('data.in_progress_assessments', 1)
            ->assertJsonPath('data.completion_rate', 50);

        // Teacher A sees only Section A
        $this->actingAs($teacherA, 'api')->getJson('/api/analytics/summary')
            ->assertOk()
            ->assertJsonPath('data.total_students', 1)
            ->assertJsonPath('data.completed_assessments', 1)
            ->assertJsonPath('data.in_progress_assessments', 0)
            ->assertJsonPath('data.completion_rate', 100);

        // Unassigned Teacher B sees zeros
        $this->actingAs($teacherB, 'api')->getJson('/api/analytics/summary')
            ->assertOk()
            ->assertJsonPath('data.total_students', 0);

        // Student is forbidden
        $this->actingAs($student1, 'api')->getJson('/api/analytics/summary')
            ->assertStatus(403);
    }
}
