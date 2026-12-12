<?php

namespace Tests\Feature;

use App\Models\Learner;
use App\Models\RecommendationRoute;
use App\Models\RouteAssessmentOption;
use App\Models\RouteAssessmentQuestion;
use App\Models\RouteAssessmentResponse;
use App\Models\RouteAssessmentSession;
use App\Models\User;
use App\Services\RiasecScoringService;
use Database\Seeders\RecommendationRouteSeeder;
use Database\Seeders\RouteAssessmentQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RiasecScoringTest extends TestCase
{
    use RefreshDatabase;

    private function seedRiasecQuestions(): void
    {
        $this->seed(RecommendationRouteSeeder::class);
        $this->seed(RouteAssessmentQuestionSeeder::class);
    }

    private function createSession(): RouteAssessmentSession
    {
        $user = User::create([
            'lrn' => '123456789012',
            'password_hash' => Hash::make('password123'),
        ]);

        $learner = Learner::create([
            'users_id' => $user->id,
            'lrn' => $user->lrn,
        ]);

        return RouteAssessmentSession::create([
            'learner_id' => $learner->id,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
    }

    private function answerAllQuestions(RouteAssessmentSession $session, array $scoresByDimension): void
    {
        $questions = RouteAssessmentQuestion::whereIn('dimension_code', RiasecScoringService::DIMENSIONS)
            ->where('is_active', true)
            ->orderBy('order_number')
            ->get();

        foreach ($questions as $question) {
            $targetScore = $scoresByDimension[$question->dimension_code];
            $option = RouteAssessmentOption::where('route_assessment_question_id', $question->id)
                ->where('score_value', $targetScore)
                ->firstOrFail();

            RouteAssessmentResponse::create([
                'route_assessment_session_id' => $session->id,
                'route_assessment_question_id' => $question->id,
                'route_assessment_option_id' => $option->id,
            ]);
        }
    }

    public function test_calculates_six_riasec_scores_and_generates_three_letter_profile(): void
    {
        $this->seedRiasecQuestions();
        $session = $this->createSession();

        // Scores per question: I=4 (20), S=3 (15), R=2 (10), C=1 (5), A=0 (0), E=0 (0)
        // Profile should be I-S-R
        $this->answerAllQuestions($session, [
            'R' => 2,
            'I' => 4,
            'A' => 0,
            'S' => 3,
            'E' => 0,
            'C' => 1,
        ]);

        $evaluation = app(RiasecScoringService::class)->evaluate($session->id);

        $this->assertEquals('completed', $evaluation->evaluation_status);
        $this->assertEquals('I-S-R', $evaluation->riasec_profile);

        $scores = $evaluation->dimensionScores->pluck('raw_score', 'dimension_code')
            ->map(fn ($v) => (int) $v)
            ->all();

        $this->assertEquals([
            'R' => 10,
            'I' => 20,
            'A' => 0,
            'S' => 15,
            'E' => 0,
            'C' => 5,
        ], $scores);
    }

    public function test_tied_scores_are_handled_deterministically_by_canonical_order(): void
    {
        $this->seedRiasecQuestions();
        $session = $this->createSession();

        // All dimensions score 2 per question -> all 10; canonical order gives R-I-A
        $this->answerAllQuestions($session, [
            'R' => 2,
            'I' => 2,
            'A' => 2,
            'S' => 2,
            'E' => 2,
            'C' => 2,
        ]);

        $evaluation = app(RiasecScoringService::class)->evaluate($session->id);

        $this->assertEquals('R-I-A', $evaluation->riasec_profile);
    }

    public function test_missing_responses_are_rejected(): void
    {
        $this->seedRiasecQuestions();
        $session = $this->createSession();

        $this->answerAllQuestions($session, [
            'R' => 2,
            'I' => 2,
            'A' => 2,
            'S' => 2,
            'E' => 2,
            'C' => 2,
        ]);

        // Delete one response so only 29 remain
        RouteAssessmentResponse::where('route_assessment_session_id', $session->id)->first()->delete();

        $this->expectException(\InvalidArgumentException::class);
        app(RiasecScoringService::class)->evaluate($session->id);
    }

    public function test_duplicate_responses_are_rejected(): void
    {
        $this->seedRiasecQuestions();
        $session = $this->createSession();

        $this->answerAllQuestions($session, [
            'R' => 2,
            'I' => 2,
            'A' => 2,
            'S' => 2,
            'E' => 2,
            'C' => 2,
        ]);

        $first = RouteAssessmentResponse::where('route_assessment_session_id', $session->id)->first();
        // Unique constraint at DB level prevents duplicates; if bypassed, service also rejects.
        try {
            DB::table('route_assessment_responses')->insert([
                'route_assessment_session_id' => $session->id,
                'route_assessment_question_id' => $first->route_assessment_question_id,
                'route_assessment_option_id' => $first->route_assessment_option_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Unique constraint at DB level already prevents duplicates
            $this->assertTrue(true);
            return;
        }

        $this->expectException(\InvalidArgumentException::class);
        app(RiasecScoringService::class)->evaluate($session->id);
    }

    public function test_invalid_score_values_including_five_are_rejected(): void
    {
        $this->seedRiasecQuestions();
        $session = $this->createSession();

        $this->answerAllQuestions($session, [
            'R' => 2,
            'I' => 2,
            'A' => 2,
            'S' => 2,
            'E' => 2,
            'C' => 2,
        ]);

        $firstResponse = RouteAssessmentResponse::where('route_assessment_session_id', $session->id)->first();
        $invalidOption = RouteAssessmentOption::create([
            'route_assessment_question_id' => $firstResponse->route_assessment_question_id,
            'option_label' => 'Invalid 5',
            'score_value' => 5,
            'order_number' => 6,
        ]);
        $firstResponse->update(['route_assessment_option_id' => $invalidOption->id]);

        $this->expectException(\InvalidArgumentException::class);
        app(RiasecScoringService::class)->evaluate($session->id);
    }
}
