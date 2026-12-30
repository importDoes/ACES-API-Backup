<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class JwtInvalidationOnPasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_jwt_is_rejected_after_password_change_while_new_jwt_and_other_users_remain_valid(): void
    {
        $userA = User::create([
            'lrn' => '111111111111',
            'password_hash' => Hash::make('OldPass123'),
        ]);
        $userB = User::create([
            'lrn' => '222222222222',
            'password_hash' => Hash::make('OtherPass123'),
        ]);

        $tokenA1 = $this->postJson('/api/auth/login', [
            'lrn' => '111111111111',
            'password' => 'OldPass123',
        ])->assertOk()->json('data.access_token');

        $tokenB = $this->postJson('/api/auth/login', [
            'lrn' => '222222222222',
            'password' => 'OtherPass123',
        ])->assertOk()->json('data.access_token');

        // Advance time by 2 seconds so password_changed_at > tokenA1.iat
        $this->travel(2)->seconds();
        auth('api')->forgetUser();

        $this->actingAs($userA, 'api')
            ->postJson('/api/auth/change-password', [
                'current_password' => 'OldPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertOk();

        // Old token for userA is rejected
        auth('api')->setToken($tokenA1);
        $this->withHeader('Authorization', "Bearer {$tokenA1}")
            ->getJson('/api/route-assessment/my-sessions')
            ->assertStatus(401);

        // Other user's token remains valid
        auth('api')->forgetUser();
        auth('api')->setToken($tokenB);
        $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->getJson('/api/route-assessment/my-sessions')
            ->assertOk();

        // New login for userA works
        $this->travel(1)->seconds();
        $tokenA2 = $this->postJson('/api/auth/login', [
            'lrn' => '111111111111',
            'password' => 'NewPass123',
        ])->assertOk()->json('data.access_token');

        auth('api')->setToken($tokenA2);
        $this->withHeader('Authorization', "Bearer {$tokenA2}")
            ->getJson('/api/route-assessment/my-sessions')
            ->assertOk();
    }
}
