<?php

namespace Tests\Feature\Superadmin;

use App\Models\Address;
use App\Models\Learner;
use App\Models\OnetOccupation;
use App\Models\RecommendationRoute;
use App\Models\Role;
use App\Models\RouteAssessmentResponse;
use App\Models\RouteAssessmentSession;
use App\Models\RouteEvaluation;
use App\Models\User;
use App\Models\UserDetail;
use Database\Seeders\PermissionRoleSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperadminContentTest extends TestCase
{
    use RefreshDatabase;

    private int $lrnSeq = 500;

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
        $user->email = "content{$lrn}@aces.local";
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

    public function test_non_superadmin_users_cannot_access_superadmin_content_endpoints(): void
    {
        foreach (['student', 'admin', 'guidance'] as $roleSlug) {
            $headers = $this->authHeadersFor($this->createUserWithRole($roleSlug));

            $this->getJson('/api/superadmin/route-content/routes', $headers)->assertStatus(403);
            $this->postJson('/api/superadmin/route-content/routes', [], $headers)->assertStatus(403);
            $this->getJson('/api/superadmin/onet-occupations', $headers)->assertStatus(403);
            $this->postJson('/api/superadmin/onet-occupations', [], $headers)->assertStatus(403);
        }
    }

    public function test_superadmin_can_crud_routes_questions_options_with_safe_delete(): void
    {
        $headers = $this->authHeadersFor($this->createUserWithRole('superadmin'));

        // Create route
        $routeRes = $this->postJson('/api/superadmin/route-content/routes', [
            'code' => 'TECH_TEST',
            'name' => 'Tech Test Route',
            'description' => 'Test route description',
            'is_active' => true,
        ], $headers)->assertStatus(201);

        $routeId = $routeRes->json('data.id');

        // Create question with options
        $qRes = $this->postJson('/api/superadmin/route-content/questions', [
            'recommendation_route_id' => $routeId,
            'dimension_code' => 'R',
            'question_text' => 'Do you enjoy building hardware?',
            'order_number' => 1,
            'options' => [
                ['option_label' => 'Strongly Agree', 'score_value' => 5, 'order_number' => 1],
                ['option_label' => 'Disagree', 'score_value' => 1, 'order_number' => 2],
            ],
        ], $headers)->assertStatus(201);

        $questionId = $qRes->json('data.id');
        $optionId = $qRes->json('data.options.0.id');

        // Route cannot be deleted while it has questions (422)
        $this->deleteJson("/api/superadmin/route-content/routes/{$routeId}", [], $headers)
            ->assertStatus(422);

        // Simulate learner response referencing the question & option
        $student = $this->createUserWithRole('student');
        $learner = Learner::create(['users_id' => $student->id, 'lrn' => $student->lrn]);
        $session = RouteAssessmentSession::create(['learner_id' => $learner->id, 'status' => 'in_progress']);
        RouteAssessmentResponse::create([
            'route_assessment_session_id' => $session->id,
            'route_assessment_question_id' => $questionId,
            'route_assessment_option_id' => $optionId,
        ]);

        // Question and option cannot be deleted while referenced by responses (422)
        $this->deleteJson("/api/superadmin/route-content/questions/{$questionId}", [], $headers)
            ->assertStatus(422);
        $this->deleteJson("/api/superadmin/route-content/options/{$optionId}", [], $headers)
            ->assertStatus(422);

        // Unused route can be deleted cleanly
        $unusedRoute = RecommendationRoute::create([
            'code' => 'UNUSED_ROUTE',
            'name' => 'Unused Route',
            'is_active' => true,
        ]);
        $this->deleteJson("/api/superadmin/route-content/routes/{$unusedRoute->id}", [], $headers)
            ->assertOk();
    }

    public function test_superadmin_can_crud_onet_occupations_with_safe_delete(): void
    {
        $headers = $this->authHeadersFor($this->createUserWithRole('superadmin'));

        $occRes = $this->postJson('/api/superadmin/onet-occupations', [
            'onet_soc_code' => '15-1252.00',
            'title' => 'Software Developers',
            'description' => 'Develop software applications.',
            'is_riasec_eligible' => true,
        ], $headers)->assertStatus(201);

        $occId = $occRes->json('data.id');

        // Add task & job title
        $this->postJson("/api/superadmin/onet-occupations/{$occId}/tasks", [
            'task' => 'Write clean PHP and React code.',
        ], $headers)->assertStatus(201);

        $this->postJson("/api/superadmin/onet-occupations/{$occId}/job-titles", [
            'job_title' => 'Full Stack Developer',
        ], $headers)->assertStatus(201);

        // Reference in RouteEvaluation -> delete should return 422
        $student = $this->createUserWithRole('student');
        $learner = Learner::create(['users_id' => $student->id, 'lrn' => $student->lrn]);
        $route = RecommendationRoute::create(['code' => 'IT', 'name' => 'IT Route', 'is_active' => true]);
        $session = RouteAssessmentSession::create(['learner_id' => $learner->id, 'status' => 'completed']);
        RouteEvaluation::create([
            'route_assessment_session_id' => $session->id,
            'learner_id' => $learner->id,
            'recommended_route_id' => $route->id,
            'selected_onet_soc_code' => '15-1252.00',
        ]);

        $this->deleteJson("/api/superadmin/onet-occupations/{$occId}", [], $headers)
            ->assertStatus(422);

        // Unreferenced O*NET occupation deletes cleanly
        $unreferenced = OnetOccupation::create([
            'onet_soc_code' => '99-9999.00',
            'title' => 'Temporary Occupation',
            'is_riasec_eligible' => false,
        ]);

        $this->deleteJson("/api/superadmin/onet-occupations/{$unreferenced->id}", [], $headers)
            ->assertOk();
    }
}
