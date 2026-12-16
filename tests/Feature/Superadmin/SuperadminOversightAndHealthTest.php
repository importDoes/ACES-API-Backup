<?php

namespace Tests\Feature\Superadmin;

use App\Models\Address;
use App\Models\Learner;
use App\Models\RecommendationRoute;
use App\Models\Role;
use App\Models\RouteAssessmentSession;
use App\Models\RouteEvaluation;
use App\Models\RouteEvaluationAIContent;
use App\Models\User;
use App\Models\UserDetail;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperadminOversightAndHealthTest extends TestCase
{
    use RefreshDatabase;

    private int $lrnSeq = 800;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            PermissionSeeder::class,
            RoleSeeder::class,
            PermissionRoleSeeder::class,
        ]);
    }

    private function createUserWithRole(string $roleSlug): User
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
        $user->email = "oversight{$lrn}@aces.local";
        $user->is_active = true;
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
        return ['Authorization' => 'Bearer '.auth('api')->login($user)];
    }

    public function test_non_superadmin_cannot_access_oversight_or_system_health(): void
    {
        foreach (['student', 'admin', 'guidance'] as $roleSlug) {
            $headers = $this->authHeadersFor($this->createUserWithRole($roleSlug));

            $this->getJson('/api/superadmin/oversight/evaluations', $headers)->assertStatus(403);
            $this->getJson('/api/superadmin/oversight/guidance-reviews', $headers)->assertStatus(403);
            $this->getJson('/api/superadmin/oversight/learner-reports', $headers)->assertStatus(403);
            $this->getJson('/api/superadmin/oversight/ai-contents', $headers)->assertStatus(403);
            $this->getJson('/api/superadmin/system-health', $headers)->assertStatus(403);
        }
    }

    public function test_superadmin_can_list_oversight_resources_and_retry_ai_safely(): void
    {
        $headers = $this->authHeadersFor($this->createUserWithRole('superadmin'));
        $student = $this->createUserWithRole('student');
        $learner = Learner::create(['users_id' => $student->id, 'lrn' => $student->lrn]);
        $route = RecommendationRoute::create(['code' => 'SKILLUP', 'name' => 'SkillUp', 'is_active' => true]);
        $session = RouteAssessmentSession::create(['learner_id' => $learner->id, 'status' => 'completed']);
        $evaluation = RouteEvaluation::create([
            'route_assessment_session_id' => $session->id,
            'recommended_route_id' => $route->id,
            'evaluation_status' => 'recommended',
        ]);
        $ai = RouteEvaluationAIContent::create([
            'route_evaluation_id' => $evaluation->id,
            'provider' => 'groq',
            'model' => 'openai/gpt-oss-20b',
            'generation_status' => 'failed',
        ]);

        $this->getJson('/api/superadmin/oversight/evaluations', $headers)
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->getJson('/api/superadmin/oversight/guidance-reviews', $headers)->assertOk();
        $this->getJson('/api/superadmin/oversight/learner-reports', $headers)->assertOk();

        $this->getJson('/api/superadmin/oversight/ai-contents', $headers)
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        // With empty API key, retry returns 422 gracefully (no 500)
        config(['services.ai_provider' => 'groq', 'services.groq.key' => '']);
        $this->postJson("/api/superadmin/oversight/ai-contents/{$ai->id}/retry", [], $headers)
            ->assertStatus(422);
    }

    public function test_system_health_never_exposes_secrets(): void
    {
        $headers = $this->authHeadersFor($this->createUserWithRole('superadmin'));

        config([
            'services.openai.key' => 'sk-super-secret-openai-value',
            'services.groq.key' => 'gsk-super-secret-groq-value',
            'app.key' => 'base64:super-secret-app-key-value',
            'jwt.secret' => 'super-secret-jwt-value',
        ]);

        $response = $this->getJson('/api/superadmin/system-health', $headers);

        $response->assertOk()
            ->assertJsonPath('data.ai.openai.key_configured', true)
            ->assertJsonPath('data.ai.groq.key_configured', true)
            ->assertJsonStructure([
                'data' => [
                    'app' => ['environment', 'php_version', 'laravel_version'],
                    'database' => ['connection', 'status', 'migrations_ran'],
                    'cache_driver',
                    'queue_connection',
                    'ai' => ['active_provider', 'openai', 'groq'],
                    'recent_activity' => ['latest_session_at', 'latest_evaluation_at', 'latest_ai_generated_at'],
                ],
            ]);

        $raw = $response->getContent();
        $this->assertStringNotContainsString('sk-super-secret-openai-value', $raw);
        $this->assertStringNotContainsString('gsk-super-secret-groq-value', $raw);
        $this->assertStringNotContainsString('super-secret-app-key-value', $raw);
        $this->assertStringNotContainsString('super-secret-jwt-value', $raw);
    }
}
