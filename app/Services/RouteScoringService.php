<?php

namespace App\Services;

use App\Models\RouteAssessmentQuestion;
use App\Models\RouteAssessmentSession;
use App\Models\RouteDimensionScore;
use App\Models\RouteEvaluation;
use App\Models\RouteRecommendation;
use App\Models\RecommendationRoute;
use Illuminate\Support\Facades\DB;

class RouteScoringService
{
    private const WEIGHTS = [
        'INTEREST' => 25,
        'SKILLS' => 20,
        'EDUCATION' => 15,
        'EXPERIENCE' => 15,
        'READINESS' => 25,
    ];

    private const SUPPORTED_RESPONSE_TYPES = [
        'agreement',
        'experience',
    ];

    private const MINIMUM_SCORE = 50;
    private const MINIMUM_DIFFERENCE = 5;

    public function evaluate(int $sessionId): RouteEvaluation
    {
        $hasRiasecQuestions = RouteAssessmentQuestion::whereIn('dimension_code', RiasecScoringService::DIMENSIONS)
            ->where('is_active', true)
            ->where('is_required', true)
            ->exists();

        if ($hasRiasecQuestions) {
            return app(RiasecScoringService::class)->evaluate($sessionId);
        }

        return DB::transaction(function () use ($sessionId) {

            $session = RouteAssessmentSession::with([
                'responses.option',
                'responses.question',
            ])->findOrFail($sessionId);

            // Validate the scoring weights before evaluation.
            if (array_sum(self::WEIGHTS) !== 100) {
                throw new \RuntimeException(
                    'Route assessment weights must total 100%.'
                );
            }

            // Retrieve both active recommendation routes.
            $routes = RecommendationRoute::whereIn('code', [
                'SKILLUP',
                'CAREERPATH',
            ])
                ->where('is_active', true)
                ->get()
                ->keyBy('code');

            if (
                !$routes->has('SKILLUP') ||
                !$routes->has('CAREERPATH')
            ) {
                throw new \RuntimeException(
                    'Both SkillUp and CareerPath routes must exist and be active.'
                );
            }

            // Retrieve all active, required questions.
            $questions = RouteAssessmentQuestion::whereIn(
                'recommendation_route_id',
                $routes->pluck('id')
            )
                ->where('is_active', true)
                ->where('is_required', true)
                ->get();

            $responses = $session->responses->keyBy(
                'route_assessment_question_id'
            );

            // Validate question configuration and stored responses
            // before creating any evaluation records.
            $this->validateAssessmentConfiguration($routes, $questions);

            $this->validateResponses($questions, $responses);

            // Create or retrieve the evaluation only after validation.
            $evaluation = RouteEvaluation::updateOrCreate(
                ['route_assessment_session_id' => $session->id],
                [
                    'evaluation_status' => 'pending',
                    'recommended_route_id' => null,
                    'evaluated_at' => null,
                ]
            );

            $evaluation->dimensionScores()->delete();
            $evaluation->recommendations()->delete();

            $scores = [];

            foreach ($routes as $code => $route) {

                $routeQuestions = $questions->where(
                    'recommendation_route_id',
                    $route->id
                );

                $weightedTotal = 0;

                foreach (self::WEIGHTS as $dimension => $weight) {

                    $dimensionQuestions = $routeQuestions->where(
                        'dimension_code',
                        $dimension
                    );

                    $values = $dimensionQuestions->map(
                        function ($question) use ($responses) {
                            return (float) $responses
                                ->get($question->id)
                                ->option
                                ->score_value;
                        }
                    );

                    $average = $values->avg();

                    // Normalize the 1–5 score to a 0–100 scale.
                    $normalized = (($average - 1) / 4) * 100;

                    // Apply the approved dimension weight.
                    $weighted = ($normalized * $weight) / 100;

                    $weightedTotal += $weighted;

                    RouteDimensionScore::create([
                        'route_evaluation_id' => $evaluation->id,
                        'recommendation_route_id' => $route->id,
                        'dimension_code' => $dimension,
                        'raw_score' => round($normalized, 2),
                        'weight' => $weight,
                        'weighted_score' => round($weighted, 2),
                    ]);
                }

                $scores[$code] = round($weightedTotal, 2);
            }

            $skillup = $scores['SKILLUP'];
            $careerpath = $scores['CAREERPATH'];

            $difference = abs($skillup - $careerpath);

            $recommendedRoute = null;
            $status = 'no_clear_recommendation';

            if (
                $skillup < self::MINIMUM_SCORE &&
                $careerpath < self::MINIMUM_SCORE
            ) {
                $status = 'no_clear_recommendation';

            } elseif ($difference < self::MINIMUM_DIFFERENCE) {
                $status = 'close_result';

            } else {
                $recommendedRoute = $skillup > $careerpath
                    ? $routes['SKILLUP']
                    : $routes['CAREERPATH'];

                $status = 'recommended';
            }

            $evaluation->update([
                'skillup_score' => $skillup,
                'careerpath_score' => $careerpath,
                'recommended_route_id' => $recommendedRoute?->id,
                'evaluation_status' => $status,
                'score_difference' => $difference,
                'explanation' => $this->buildExplanation(
                    $skillup,
                    $careerpath,
                    $status
                ),
                'evaluated_at' => now(),
            ]);

            // Rank both routes for comparison.
            $rankedRoutes = [
                [
                    'route' => $routes['SKILLUP'],
                    'score' => $skillup,
                ],
                [
                    'route' => $routes['CAREERPATH'],
                    'score' => $careerpath,
                ],
            ];

            usort(
                $rankedRoutes,
                fn ($a, $b) => $b['score'] <=> $a['score']
            );

            foreach ($rankedRoutes as $index => $item) {

                RouteRecommendation::create([
                    'route_evaluation_id' => $evaluation->id,
                    'recommendation_route_id' => $item['route']->id,
                    'rank' => $index + 1,
                    'compatibility_score' => $item['score'],
                    'explanation' => $status === 'recommended'
                        ? 'Ranked according to the weighted assessment score.'
                        : 'Shown for comparison; no definitive route recommendation was generated.',
                    'is_primary' => $recommendedRoute?->id === $item['route']->id,
                ]);
            }

            return $evaluation->load([
                'dimensionScores',
                'recommendations.recommendationRoute',
                'recommendedRoute',
            ]);
        });
    }

    /**
     * Validate route questions and scoring configuration.
     */
    private function validateAssessmentConfiguration(
        $routes,
        $questions
    ): void {
        foreach (['SKILLUP', 'CAREERPATH'] as $code) {

            $route = $routes->get($code);

            $routeQuestions = $questions->where(
                'recommendation_route_id',
                $route->id
            );

            foreach ($routeQuestions as $question) {

                if (!array_key_exists(
                    $question->dimension_code,
                    self::WEIGHTS
                )) {
                    throw new \RuntimeException(
                        "Unsupported assessment dimension: {$question->dimension_code}."
                    );
                }

                if (!in_array(
                    $question->response_type,
                    self::SUPPORTED_RESPONSE_TYPES,
                    true
                )) {
                    throw new \RuntimeException(
                        "Unsupported response type for question ID {$question->id}."
                    );
                }
            }

            foreach (self::WEIGHTS as $dimension => $weight) {

                $dimensionQuestions = $routeQuestions->where(
                    'dimension_code',
                    $dimension
                );

                if ($dimensionQuestions->isEmpty()) {
                    throw new \RuntimeException(
                        "Missing {$dimension} questions for {$code}."
                    );
                }
            }
        }
    }

    /**
     * Validate stored responses before calculating scores.
     */
    private function validateResponses(
        $questions,
        $responses
    ): void {
        foreach ($questions as $question) {

            $response = $responses->get($question->id);

            if (!$response || !$response->option) {
                throw new \InvalidArgumentException(
                    'The assessment is incomplete. Please answer all required questions.'
                );
            }

            // Confirm that the response references the correct question.
            if (
                (int) $response->route_assessment_question_id !==
                (int) $question->id
            ) {
                throw new \RuntimeException(
                    "Invalid response-question relationship for question ID {$question->id}."
                );
            }

            // Confirm that the selected option belongs to that question.
            if (
                (int) $response->option->route_assessment_question_id !==
                (int) $question->id
            ) {
                throw new \RuntimeException(
                    "Invalid option-question relationship for question ID {$question->id}."
                );
            }

            // Ensure every score follows the expected 0–4 or 1–5 scale.
            $score = $response->option->score_value;

            if ($score < 0 || $score > 5) {
                throw new \RuntimeException(
                    "Invalid score value for question ID {$question->id}."
                );
            }
        }
    }

    /**
     * Build a preliminary recommendation explanation.
     */
    private function buildExplanation(
        float $skillup,
        float $careerpath,
        string $status
    ): string {
        if ($status === 'no_clear_recommendation') {
            return 'Both route scores are below the preliminary minimum threshold. Guidance review is recommended.';
        }

        if ($status === 'close_result') {
            return 'The route scores are close. Further guidance assessment is recommended before selecting a pathway.';
        }

        $winner = $skillup > $careerpath
            ? 'SkillUp Path'
            : 'CareerPath';

        return "{$winner} obtained the higher weighted assessment score. This is a preliminary recommendation subject to guidance personnel review.";
    }
}
