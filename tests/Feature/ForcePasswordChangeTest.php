<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForcePasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(bool $mustChange): User
    {
        $role = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student', 'description' => 'Student']);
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
            'lrn' => '123456789012',
            'password_hash' => Hash::make('TempPass123'),
        ]);
        $user->must_change_password = $mustChange;
        $user->save();

        UserDetail::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'name' => 'Test Student',
            'email' => 'student@aces.local',
            'age' => '18',
            'gender' => 'Male',
            'address_id' => $address->id,
            'birthdate' => '2007-01-01',
            'contact_number' => '09170000000',
        ]);

        return $user;
    }

    public function test_flagged_user_is_blocked_from_protected_apis_until_password_changed(): void
    {
        $user = $this->createStudent(true);

        // Blocked from normal protected APIs
        $this->actingAs($user, 'api')
            ->getJson('/api/route-assessment/my-sessions')
            ->assertStatus(403);

        // Allowed to fetch /api/auth/me
        $this->actingAs($user, 'api')
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.must_change_password', true);

        // Invalid current password does not clear flag
        $this->actingAs($user, 'api')
            ->postJson('/api/auth/change-password', [
                'current_password' => 'WrongPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertStatus(422);
        $this->assertTrue($user->fresh()->must_change_password);

        // Valid password change clears flag
        $this->actingAs($user, 'api')
            ->postJson('/api/auth/change-password', [
                'current_password' => 'TempPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertOk();
        $this->assertFalse($user->fresh()->must_change_password);

        // Now allowed to access protected APIs
        $this->actingAs($user->fresh(), 'api')
            ->getJson('/api/route-assessment/my-sessions')
            ->assertOk();
    }

    public function test_superadmin_created_user_must_change_password_before_accessing_protected_apis(): void
    {
        $superadminRole = Role::firstOrCreate(['slug' => 'superadmin'], ['name' => 'Superadmin', 'description' => 'Superadmin']);
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student', 'description' => 'Student']);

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

        $superadmin = User::create([
            'lrn' => '999999999991',
            'password_hash' => Hash::make('AdminPass123'),
        ]);
        UserDetail::create([
            'user_id' => $superadmin->id,
            'role_id' => $superadminRole->id,
            'name' => 'Super Admin',
            'email' => 'superadmin@aces.local',
            'age' => '30',
            'gender' => 'Female',
            'address_id' => $address->id,
            'birthdate' => '1995-01-01',
            'contact_number' => '09170000001',
        ]);

        $this->actingAs($superadmin, 'api')
            ->postJson('/api/superadmin/users', [
                'lrn' => '123456789099',
                'email' => 'created.student@aces.local',
                'password' => 'TempPass123',
                'role_id' => $studentRole->id,
                'name' => 'Created Student',
                'gender' => 'Male',
                'birthdate' => '2007-05-10',
                'contact_number' => '09170000099',
                'address_id' => $address->id,
            ])
            ->assertStatus(201);

        $createdUser = User::where('lrn', '123456789099')->firstOrFail();
        $this->assertTrue($createdUser->must_change_password);

        // Blocked from protected endpoints before changing password
        $this->actingAs($createdUser, 'api')
            ->getJson('/api/route-assessment/my-sessions')
            ->assertStatus(403);

        // Allowed to change password, which clears must_change_password
        $this->actingAs($createdUser, 'api')
            ->postJson('/api/auth/change-password', [
                'current_password' => 'TempPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertOk();

        $this->assertFalse($createdUser->fresh()->must_change_password);

        $this->actingAs($createdUser->fresh(), 'api')
            ->getJson('/api/route-assessment/my-sessions')
            ->assertOk();
    }
}
