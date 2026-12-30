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

    public function test_selecting_older_attempt_shows_its_own_recommendations_and_roadmap(): void
    {
        [$user, $session1] = $this->seedData();

        \App\Models\OnetOccupation::firstOrCreate(
            ['onet_soc_code' => '15-1252.00'],
            [
                'title' => 'Software Developers',
                'description' => 'Develop software.',
                'realistic' => 5.0,
                'investigative' => 7.0,
                'artistic' => 4.0,
                'social' => 3.0,
                'enterprising' => 2.0,
                'conventional' => 4.0,
                'is_eligible_for_matching' => true,
            ]
        );

        // Attempt 1 selects 17-2141.00 (Mechanical Engineers)
        $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session1->id}/select-occupation", [
                'onet_soc_code' => '17-2141.00',
            ])
            ->assertOk();

        // Attempt 2 selects 15-1252.00 (Software Developers)
        $learner = Learner::where('users_id', $user->id)->firstOrFail();
        $session2 = RouteAssessmentSession::create([
            'learner_id' => $learner->id,
            'status' => 'completed',
            'started_at' => now(),
            'completed_at' => now(),
        ]);
        $eval2 = \App\Models\RouteEvaluation::create([
            'route_assessment_session_id' => $session2->id,
            'evaluation_status' => 'completed',
            'riasec_profile' => 'RIA',
        ]);
        foreach (['R' => 16, 'I' => 18, 'A' => 10, 'S' => 6, 'E' => 8, 'C' => 10] as $dim => $score) {
            \App\Models\RouteDimensionScore::create([
                'route_evaluation_id' => $eval2->id,
                'recommendation_route_id' => 1,
                'weight' => 1.0,
                'dimension_code' => $dim,
                'raw_score' => $score,
                'weighted_score' => round(($score / 20) * 100, 2),
                'percentage' => round(($score / 20) * 100, 2),
            ]);
        }

        $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session2->id}/select-occupation", [
                'onet_soc_code' => '17-2141.00',
            ])
            ->assertOk();

        // Retrieving Attempt 1 result still shows Attempt 1's selected career & roadmap
        $r1 = $this->actingAs($user, 'api')->getJson("/api/route-assessment/sessions/{$session1->id}/result")->assertOk()->json('data');
        $r2 = $this->actingAs($user, 'api')->getJson("/api/route-assessment/sessions/{$session2->id}/result")->assertOk()->json('data');

        $this->assertNotNull($r1['learner_roadmap']['id']);
        $this->assertNotNull($r2['learner_roadmap']['id']);
        $this->assertNotEquals($r1['learner_roadmap']['id'], $r2['learner_roadmap']['id']);
    }

    public function test_switching_careers_in_same_attempt_preserves_each_roadmap_and_progress(): void
    {
        [$user, $session] = $this->seedData();

        $baseOcc = \App\Models\OnetOccupation::where('onet_soc_code', '17-2141.00')->firstOrFail();
        $careerB = $baseOcc->replicate();
        $careerB->onet_soc_code = '15-1252.00';
        $careerB->title = 'Software Developers';
        $careerB->save();

        // Select Career A and mark step 1 completed
        $resA = $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/select-occupation", [
                'onet_soc_code' => '17-2141.00',
            ])
            ->assertOk();
        $roadmapAId = $resA->json('data.id');
        $stepA = \App\Models\LearnerRoadmapStep::where('learner_roadmap_id', $roadmapAId)->firstOrFail();
        $stepA->update(['status' => 'completed']);

        // Switch to Career B in the same attempt
        $resB = $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/select-occupation", [
                'onet_soc_code' => $careerB->onet_soc_code,
            ])
            ->assertOk();
        $roadmapBId = $resB->json('data.id');
        $this->assertNotEquals($roadmapAId, $roadmapBId);

        // Switch back to Career A: reopens existing roadmap with progress intact
        $this->travel(1)->seconds();
        $resA2 = $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/select-occupation", [
                'onet_soc_code' => '17-2141.00',
            ])
            ->assertOk();
        $this->assertEquals($roadmapAId, $resA2->json('data.id'));
        $this->assertEquals('completed', $stepA->fresh()->status);

        // RouteEvaluation::learnerRoadmap returns Career A (the currently selected career)
        $resultA = $this->actingAs($user, 'api')
            ->getJson("/api/route-assessment/sessions/{$session->id}/result")
            ->assertOk();
        $this->assertEquals($roadmapAId, $resultA->json('data.learner_roadmap.id'));
    }

    public function test_legacy_roadmap_with_null_occupation_code_reopens_without_duplicate(): void
    {
        [$user, $session] = $this->seedData();

        $res1 = $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/select-occupation", [
                'onet_soc_code' => '17-2141.00',
            ])
            ->assertOk();
        $roadmapId = $res1->json('data.id');

        // Simulate pre-migration legacy roadmap with null selected_onet_soc_code and completed step
        LearnerRoadmap::whereKey($roadmapId)->update(['selected_onet_soc_code' => null]);
        $step = \App\Models\LearnerRoadmapStep::where('learner_roadmap_id', $roadmapId)->firstOrFail();
        $step->update(['status' => 'completed']);

        // Reselecting its career reopens the same roadmap with progress intact and backfills code
        $res2 = $this->actingAs($user, 'api')
            ->postJson("/api/route-assessment/sessions/{$session->id}/select-occupation", [
                'onet_soc_code' => '17-2141.00',
            ])
            ->assertOk();

        $this->assertEquals($roadmapId, $res2->json('data.id'));
        $this->assertEquals('17-2141.00', LearnerRoadmap::findOrFail($roadmapId)->selected_onet_soc_code);
        $this->assertEquals('completed', $step->fresh()->status);
        $this->assertEquals(1, LearnerRoadmap::where('route_evaluation_id', $session->evaluation->id)->count());
    }
}
