<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Learner;
use App\Models\Role;
use App\Models\RouteAssessmentSession;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class P0BAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $slug, string $lrn, string $email): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $slug],
            ['name' => ucfirst($slug), 'description' => "{$slug} role"]
        );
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
        $user = User::create([
            'lrn' => $lrn,
            'password_hash' => Hash::make('Password123!'),
        ]);
        UserDetail::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'name' => ucfirst($slug) . ' User',
            'email' => $email,
            'age' => '20',
            'gender' => 'Male',
            'address_id' => $address->id,
            'birthdate' => '2005-01-01',
            'contact_number' => '09170000000',
        ]);

        if ($slug === 'student') {
            Learner::create([
                'users_id' => $user->id,
                'lrn' => $user->lrn,
            ]);
        }

        return $user;
    }

    public function test_student_cannot_access_another_students_session_or_modify_other_user_role(): void
    {
        $studentA = $this->createUserWithRole('student', '111111111111', 'a@aces.local');
        $studentB = $this->createUserWithRole('student', '222222222222', 'b@aces.local');
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin', 'description' => 'Admin']);

        $sessionB = RouteAssessmentSession::create([
            'learner_id' => Learner::where('users_id', $studentB->id)->value('id'),
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $this->actingAs($studentA, 'api')
            ->getJson("/api/route-assessment/sessions/{$sessionB->id}/result")
            ->assertStatus(403);

        $this->actingAs($studentA, 'api')
            ->putJson("/api/user-details/{$studentB->userDetails->id}", [
                'role_id' => $adminRole->id,
                'name' => 'Hacked',
            ])
            ->assertStatus(403);
    }

    public function test_teacher_cannot_access_superadmin_or_rbac_endpoints(): void
    {
        $teacher = $this->createUserWithRole('teacher', '333333333333', 'teacher@aces.local');

        $this->actingAs($teacher, 'api')->getJson('/api/superadmin/overview')->assertStatus(403);
        $this->actingAs($teacher, 'api')->getJson('/api/superadmin/users')->assertStatus(403);
        $this->actingAs($teacher, 'api')->getJson('/api/superadmin/system-health')->assertStatus(403);
    }

    public function test_admin_cannot_access_superadmin_endpoints_but_can_view_user_details(): void
    {
        $admin = $this->createUserWithRole('admin', '444444444444', 'admin@aces.local');

        $this->actingAs($admin, 'api')->getJson('/api/superadmin/overview')->assertStatus(403);
        $this->actingAs($admin, 'api')->getJson('/api/user-details')->assertOk();
    }

    public function test_superadmin_retains_system_management_access(): void
    {
        $superadmin = $this->createUserWithRole('superadmin', '555555555555', 'superadmin@aces.local');

        $this->actingAs($superadmin, 'api')->getJson('/api/superadmin/overview')->assertOk();
        $this->actingAs($superadmin, 'api')->getJson('/api/superadmin/system-health')->assertOk();
    }
}
