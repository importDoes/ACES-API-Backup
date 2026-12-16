<?php

namespace Tests\Feature\Superadmin;

use App\Models\Address;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDetail;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SuperadminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperadminRbacTest extends TestCase
{
    use RefreshDatabase;

    private int $lrnSeq = 100;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            PermissionSeeder::class,
            RoleSeeder::class,
            PermissionRoleSeeder::class,
        ]);
    }

    private function createUserWithRole(string $roleSlug, bool $isActive = true): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $address = Address::firstOrCreate([
            'address_number' => '100',
            'street' => 'Test St',
            'barangay' => 'Brgy 1',
            'district' => 'Dist 1',
            'municipality' => 'Test City',
            'city' => 'Manila',
            'province' => 'Metro Manila',
            'zip_code' => '1000',
        ]);

        $lrn = str_pad((string) $this->lrnSeq++, 12, '0', STR_PAD_LEFT);
        $user = User::create([
            'lrn' => $lrn,
            'password_hash' => Hash::make('Password123!'),
        ]);
        $user->email = "user{$lrn}@aces.local";
        $user->is_active = $isActive;
        $user->save();

        UserDetail::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'name' => "Test {$roleSlug}",
            'email' => $user->email,
            'age' => '25',
            'gender' => 'Male',
            'address_id' => $address->id,
            'birthdate' => '2000-01-01',
            'contact_number' => '09171234567',
            'parent_guardian_name' => null,
            'guardian_contact_number' => null,
        ]);

        return $user->load('userDetails.role');
    }

    private function authHeadersFor(User $user): array
    {
        $token = auth('api')->login($user);

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_superadmin_endpoints_reject_unauthenticated_and_non_superadmin_roles(): void
    {
        $this->getJson('/api/superadmin/overview')->assertStatus(401);

        foreach (['student', 'admin', 'guidance'] as $roleSlug) {
            $user = $this->createUserWithRole($roleSlug);
            $headers = $this->authHeadersFor($user);

            $this->getJson('/api/superadmin/overview', $headers)->assertStatus(403);
            $this->getJson('/api/superadmin/users', $headers)->assertStatus(403);
            $this->getJson('/api/superadmin/roles', $headers)->assertStatus(403);
            $this->getJson('/api/superadmin/system-health', $headers)->assertStatus(403);
        }
    }

    public function test_superadmin_can_view_overview_and_system_health(): void
    {
        $superadmin = $this->createUserWithRole('superadmin');
        $headers = $this->authHeadersFor($superadmin);

        $this->getJson('/api/superadmin/overview', $headers)
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [
                    'users' => ['total', 'active', 'inactive', 'by_role'],
                    'assessments' => [
                        'route_sessions_total',
                        'route_sessions_completed',
                        'route_sessions_in_progress',
                        'completion_rate',
                    ],
                    'ai' => ['total', 'completed', 'failed', 'pending', 'by_provider'],
                    'top_routes',
                    'recent_sessions',
                ],
            ]);

        $this->getJson('/api/superadmin/system-health', $headers)
            ->assertOk()
            ->assertJsonPath('data.database.status', 'ok')
            ->assertJsonStructure([
                'data' => [
                    'app' => ['environment', 'php_version', 'laravel_version'],
                    'database' => ['connection', 'status'],
                    'ai' => ['active_provider', 'openai', 'groq'],
                ],
            ]);
    }

    public function test_superadmin_can_create_user_and_toggle_active_status(): void
    {
        $superadmin = $this->createUserWithRole('superadmin');
        $headers = $this->authHeadersFor($superadmin);
        $guidanceRole = Role::where('slug', 'guidance')->firstOrFail();

        $createRes = $this->postJson('/api/superadmin/users', [
            'lrn' => '888888888881',
            'email' => 'guidance1@aces.local',
            'password' => 'SecretPass123!',
            'role_id' => $guidanceRole->id,
            'name' => 'Guidance Counselor One',
            'gender' => 'Female',
            'birthdate' => '1990-05-15',
            'contact_number' => '09171112222',
        ], $headers);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.user_details.role.slug', 'guidance');

        $createdUserId = $createRes->json('data.id');

        $this->assertDatabaseHas('guidance_personnels', [
            'user_id' => $createdUserId,
        ]);

        // Deactivate user
        $this->patchJson("/api/superadmin/users/{$createdUserId}/status", [
            'is_active' => false,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Deactivated user cannot log in
        $this->postJson('/api/auth/login', [
            'lrn' => '888888888881',
            'password' => 'SecretPass123!',
        ])->assertStatus(403);
    }

    public function test_superadmin_cannot_self_lockout_or_remove_last_active_superadmin(): void
    {
        $superadmin = $this->createUserWithRole('superadmin');
        $headers = $this->authHeadersFor($superadmin);
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        // Cannot deactivate self
        $this->patchJson("/api/superadmin/users/{$superadmin->id}/status", [
            'is_active' => false,
        ], $headers)->assertStatus(422);

        // Cannot demote self
        $this->patchJson("/api/superadmin/users/{$superadmin->id}/role", [
            'role_id' => $adminRole->id,
        ], $headers)->assertStatus(422);

        // Create second superadmin; demote second is allowed while first is active
        $secondSuperadmin = $this->createUserWithRole('superadmin');
        $this->patchJson("/api/superadmin/users/{$secondSuperadmin->id}/role", [
            'role_id' => $adminRole->id,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.user_details.role.slug', 'admin');
    }

    public function test_non_superadmin_cannot_escalate_role_via_user_details_update(): void
    {
        $student = $this->createUserWithRole('student');
        $admin = $this->createUserWithRole('admin');
        $superadminRole = Role::where('slug', 'superadmin')->firstOrFail();

        // Student cannot change own role_id
        $this->putJson("/api/user-details/{$student->userDetails->id}", [
            'name' => 'Updated Student',
            'role_id' => $superadminRole->id,
        ], $this->authHeadersFor($student))->assertOk();

        $this->assertEquals(
            'student',
            $student->userDetails->fresh()->role->slug
        );

        // Admin cannot escalate student or self to superadmin via user-details
        $this->putJson("/api/user-details/{$admin->userDetails->id}", [
            'name' => 'Updated Admin',
            'role_id' => $superadminRole->id,
        ], $this->authHeadersFor($admin))->assertOk();

        $this->assertEquals(
            'admin',
            $admin->userDetails->fresh()->role->slug
        );
    }

    public function test_superadmin_can_manage_roles_permissions_and_matrix(): void
    {
        $superadmin = $this->createUserWithRole('superadmin');
        $headers = $this->authHeadersFor($superadmin);

        $roleRes = $this->postJson('/api/superadmin/roles', [
            'slug' => 'auditor',
            'name' => 'System Auditor',
            'description' => 'Read-only auditor role',
        ], $headers)->assertStatus(201);

        $roleId = $roleRes->json('data.id');
        $permIds = Permission::whereIn('action', ['view_reports', 'view_assessment_results'])
            ->pluck('id')
            ->all();

        $this->putJson("/api/superadmin/roles/{$roleId}/permissions", [
            'permission_ids' => $permIds,
        ], $headers)
            ->assertOk()
            ->assertJsonCount(2, 'data.permissions');

        $this->getJson('/api/superadmin/permission-roles', $headers)
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['roles', 'permissions'],
            ]);
    }

    public function test_superadmin_seeder_is_idempotent(): void
    {
        $this->seed(SuperadminSeeder::class);
        $this->seed(SuperadminSeeder::class);

        $user = User::where('lrn', SuperadminSeeder::DEFAULT_LRN)->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->is_active);
        $this->assertEquals('superadmin', $user->userDetails->role->slug);
    }
}
