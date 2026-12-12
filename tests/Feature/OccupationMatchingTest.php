<?php

namespace Tests\Feature;

use App\Models\Learner;
use App\Models\OnetOccupation;
use App\Models\OnetOccupationTask;
use App\Models\RecommendationRoute;
use App\Models\RouteAssessmentSession;
use App\Models\RouteDimensionScore;
use App\Models\RouteEvaluation;
use App\Models\User;
use App\Services\OccupationMatchingService;
use Database\Seeders\RecommendationRouteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OccupationMatchingTest extends TestCase
{
    use RefreshDatabase;

    private function createEvaluationWithScores(array $scores, string $profile = 'R-I-E'): RouteEvaluation
    {
        $this->seed(RecommendationRouteSeeder::class);
        $route = RecommendationRoute::first();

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
            'status' => 'completed',
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        $evaluation = RouteEvaluation::create([
            'route_assessment_session_id' => $session->id,
            'evaluation_status' => 'completed',
            'riasec_profile' => $profile,
            'evaluated_at' => now(),
        ]);

        foreach ($scores as $dim => $raw) {
            RouteDimensionScore::create([
                'route_evaluation_id' => $evaluation->id,
                'recommendation_route_id' => $route->id,
                'dimension_code' => $dim,
                'raw_score' => $raw,
                'weight' => 0,
                'weighted_score' => round(($raw / 20) * 100, 2),
            ]);
        }

        return $evaluation;
    }

    public function test_matches_eligible_occupations_and_excludes_ineligible(): void
    {
        $evaluation = $this->createEvaluationWithScores([
            'R' => 20, 'I' => 16, 'A' => 4, 'S' => 4, 'E' => 12, 'C' => 8,
        ]);

        $occ1 = OnetOccupation::create([
            'onet_soc_code' => '17-2141.00',
            'title' => 'Mechanical Engineers',
            'description' => 'Perform engineering duties.',
            'riasec_r' => 6.80, 'riasec_i' => 6.00, 'riasec_a' => 1.50,
            'riasec_s' => 1.50, 'riasec_e' => 4.00, 'riasec_c' => 3.00,
            'first_high_point' => 1, 'second_high_point' => 2, 'third_high_point' => 5,
            'is_riasec_eligible' => true,
        ]);
        OnetOccupationTask::create([
            'onet_occupation_id' => $occ1->id,
            'task_id' => 1,
            'task' => 'Design mechanical systems.',
            'task_type' => 'Core',
        ]);

        OnetOccupation::create([
            'onet_soc_code' => '27-1014.00',
            'title' => 'Special Effects Artists',
            'description' => 'Create visual effects.',
            'riasec_r' => 2.00, 'riasec_i' => 2.00, 'riasec_a' => 7.00,
            'riasec_s' => 2.00, 'riasec_e' => 2.00, 'riasec_c' => 2.00,
            'first_high_point' => 3, 'second_high_point' => 1, 'third_high_point' => 2,
            'is_riasec_eligible' => true,
        ]);

        // Ineligible occupation (missing OI values)
        OnetOccupation::create([
            'onet_soc_code' => '99-9999.00',
            'title' => 'Ineligible Occupation',
            'description' => 'Missing RIASEC.',
            'is_riasec_eligible' => false,
        ]);

        $matches = app(OccupationMatchingService::class)->match($evaluation);

        $this->assertCount(2, $matches);
        $this->assertEquals('17-2141.00', $matches[0]['onet_soc_code']);
        $this->assertGreaterThan($matches[1]['similarity_score'], $matches[0]['similarity_score']);
        $this->assertCount(1, $matches[0]['tasks']);

        // Ensure original student scores were not modified
        $this->assertEquals(20, (int) $evaluation->fresh()->dimensionScores->firstWhere('dimension_code', 'R')->raw_score);
    }

    public function test_ties_are_broken_deterministically_by_onet_soc_code(): void
    {
        $evaluation = $this->createEvaluationWithScores([
            'R' => 10, 'I' => 10, 'A' => 10, 'S' => 10, 'E' => 10, 'C' => 10,
        ]);

        OnetOccupation::create([
            'onet_soc_code' => '20-0000.00',
            'title' => 'Second Code',
            'riasec_r' => 4.0, 'riasec_i' => 4.0, 'riasec_a' => 4.0,
            'riasec_s' => 4.0, 'riasec_e' => 4.0, 'riasec_c' => 4.0,
            'is_riasec_eligible' => true,
        ]);
        OnetOccupation::create([
            'onet_soc_code' => '10-0000.00',
            'title' => 'First Code',
            'riasec_r' => 4.0, 'riasec_i' => 4.0, 'riasec_a' => 4.0,
            'riasec_s' => 4.0, 'riasec_e' => 4.0, 'riasec_c' => 4.0,
            'is_riasec_eligible' => true,
        ]);

        $matches = app(OccupationMatchingService::class)->match($evaluation);

        $this->assertEquals('10-0000.00', $matches[0]['onet_soc_code']);
        $this->assertEquals('20-0000.00', $matches[1]['onet_soc_code']);
    }
}
