<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_change_own_password_and_login_with_new_password(): void
    {
        $user = User::create([
            'lrn' => '123456789012',
            'password_hash' => Hash::make('OldPass123'),
        ]);

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/auth/change-password', [
                'current_password' => 'OldPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password_hash));

        $loginRes = $this->postJson('/api/auth/login', [
            'lrn' => '123456789012',
            'password' => 'NewPass123',
        ]);
        $loginRes->assertOk()->assertJsonStructure(['data' => ['access_token']]);
    }

    public function test_incorrect_current_password_is_rejected(): void
    {
        $user = User::create([
            'lrn' => '123456789012',
            'password_hash' => Hash::make('OldPass123'),
        ]);

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/auth/change-password', [
                'current_password' => 'WrongPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ]);

        $response->assertStatus(422);
        $this->assertTrue(Hash::check('OldPass123', $user->fresh()->password_hash));
    }

    public function test_weak_password_is_rejected(): void
    {
        $user = User::create([
            'lrn' => '123456789012',
            'password_hash' => Hash::make('OldPass123'),
        ]);

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/auth/change-password', [
                'current_password' => 'OldPass123',
                'password' => 'weak',
                'password_confirmation' => 'weak',
            ]);

        $response->assertStatus(422);
    }

    public function test_unauthenticated_user_cannot_change_password(): void
    {
        $response = $this->postJson('/api/auth/change-password', [
            'current_password' => 'OldPass123',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ]);

        $response->assertStatus(401);
    }

    public function test_deactivated_user_cannot_change_password(): void
    {
        $user = User::create([
            'lrn' => '123456789012',
            'password_hash' => Hash::make('OldPass123'),
        ]);
        $user->is_active = false;
        $user->save();

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/auth/change-password', [
                'current_password' => 'OldPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ]);

        $response->assertStatus(403);
    }

    public function test_new_password_equal_to_current_password_is_rejected(): void
    {
        $user = User::create([
            'lrn' => '123456789016',
            'password_hash' => Hash::make('OldPass123'),
        ]);

        $this->actingAs($user, 'api')
            ->postJson('/api/auth/change-password', [
                'current_password' => 'OldPass123',
                'password' => 'OldPass123',
                'password_confirmation' => 'OldPass123',
            ])
            ->assertStatus(422);
    }

    public function test_change_password_is_rate_limited(): void
    {
        $user = User::create([
            'lrn' => '123456789017',
            'password_hash' => Hash::make('OldPass123'),
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user, 'api')
                ->postJson('/api/auth/change-password', [
                    'current_password' => 'WrongPass123',
                    'password' => 'NewPass123',
                    'password_confirmation' => 'NewPass123',
                ])
                ->assertStatus(422);
        }

        $this->actingAs($user, 'api')
            ->postJson('/api/auth/change-password', [
                'current_password' => 'WrongPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertStatus(429);
    }
}
