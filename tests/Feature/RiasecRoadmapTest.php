<?php

namespace Tests\Feature;

use App\Models\Learner;
use App\Models\LearnerRoadmap;
use App\Models\OnetOccupation;
use App\Models\OnetOccupationTask;
use App\Models\RouteAssessmentOption;
use App\Models\RouteAssessmentQuestion;
use App\Models\RouteAssessmentResponse;
use App\Models\RouteAssessmentSession;
use App\Models\User;
use App\Services\RiasecScoringService;
use Database\Seeders\RecommendationRouteSeeder;
use Database\Seeders\RoadmapTemplateSeeder;
use Database\Seeders\RouteAssessmentQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RiasecRoadmapTest extends TestCase
{
    use RefreshDatabase;

    private function seedData(): array
    {
        $this->seed(RecommendationRouteSeeder::class);
        $this->seed(RoadmapTemplateSeeder::class);
        $this->seed(RouteAssessmentQuestionSeeder::class);

        $occ = OnetOccupation::create([
            'onet_soc_code' => '17-2141.00',
            'title' => 'Mechanical Engineers',
            'description' => 'Perform engineering duties.',
            'riasec_r' => 6.80,
            'riasec_i' => 6.00,
            'riasec_a' => 1.50,
            'riasec_s' => 1.50,
            'riasec_e' => 4.00,
            'riasec_c' => 3.00,
            'first_high_point' => 1,
            'second_high_point' => 2,
            'third_high_point' => 5,
            'is_riasec_eligible' => true,
        ]);

        OnetOccupationTask::create([
            'onet_occupation_id' => $occ->id,
            'task_id' => 1,
            'task' => 'Design mechanical systems.',
            'task_type' => 'Core',
        ]);

        $user = User::create([
            'lrn' => '123456789012',
            'password_hash' => Hash::make('password123'),
        ]);
        $learner = Learner::create([
            'users_id' => $user->id,
            'lrn' => $user->lrn,
        ]);
        $session = RouteAssessmentSession::create([
            'learner_id' => $learner->id,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $questions = RouteAssessmentQuestion::whereIn('dimension_code', RiasecScoringService::DIMENSIONS)
            ->where('is_active', true)
            ->get();

        foreach ($questions as $q) {
            $opt = RouteAssessmentOption::where('route_assessment_question_id', $q->id)
                ->where('score_value', $q->dimension_code === 'R' ? 4 : 2)
                ->firstOrFail();

            RouteAssessmentResponse::create([
                'route_assessment_session_id' => $session->id,
                'route_assessment_question_id' => $q->id,
                'route_assessment_option_id' => $opt->id,
            ]);
        }

        $evaluation = app(RiasecScoringService::class)->evaluate($session->id);

        return [$user, $session, $evaluation];
    }

    public function test_student_can_select_top_five_occupation_and_generate_roadmap_without_duplicates(): void
    {
        [$user, $session, $evaluation] = $this->seedData();

        $res1 = $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/select-occupation", [
                'onet_soc_code' => '17-2141.00',
            ]);

        $res1->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.route_evaluation_id', $evaluation->id);

        $this->assertEquals('17-2141.00', $evaluation->fresh()->selected_onet_soc_code);
        $this->assertCount(6, $res1->json('data.steps'));

        // Re-selecting the same occupation does not create a duplicate roadmap
        $res2 = $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/select-occupation", [
                'onet_soc_code' => '17-2141.00',
            ]);

        $res2->assertOk();
        $this->assertEquals(1, LearnerRoadmap::where('route_evaluation_id', $evaluation->id)->count());
    }

    public function test_student_cannot_select_occupation_outside_their_matches(): void
    {
        [$user, $session] = $this->seedData();

        $res = $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/select-occupation", [
                'onet_soc_code' => '99-9999.00',
            ]);

        $res->assertStatus(422);
    }

    public function test_student_cannot_select_occupation_for_another_students_session(): void
    {
        [, $session] = $this->seedData();

        $otherUser = User::create([
            'lrn' => '999999999999',
            'password_hash' => Hash::make('password123'),
        ]);
        Learner::create([
            'users_id' => $otherUser->id,
            'lrn' => $otherUser->lrn,
        ]);

        $res = $this->actingAs($otherUser, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/select-occupation", [
                'onet_soc_code' => '17-2141.00',
            ]);

        $res->assertStatus(403);
    }
}
