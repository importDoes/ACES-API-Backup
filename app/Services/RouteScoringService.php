<?php

namespace App\Services;

use App\Models\RouteAssessmentSession;
use App\Models\RouteEvaluation;
use App\Models\RouteDimensionScore;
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

    private const MINIMUM_SCORE = 50;
    private const MINIMUM_DIFFERENCE = 5;

    public function evaluate(int $sessionId): RouteEvaluation
    {
        return DB::transaction(function () use ($sessionId) {

            $session = RouteAssessmentSession::with([
                'responses.option',
                'responses.question',
            ])->findOrFail($sessionId);

            $routes = RecommendationRoute::whereIn('code', [
                'SKILLUP',
                'CAREERPATH',
            ])->get()->keyBy('code');

            if ($routes->count() !== 2) {
                throw new \RuntimeException(
                    'Both SkillUp and CareerPath routes must exist.'
                );
            }

            $questions = \App\Models\RouteAssessmentQuestion::whereIn(
                'recommendation_route_id',
                $routes->pluck('id')
            )->where('is_active', true)->where('is_required', true)->get();

            $responses = $session->responses->keyBy(
                'route_assessment_question_id'
            );

            $missing = $questions->contains(function ($question) use ($responses) {
                $response = $responses->get($question->id);

                return !$response || !$response->option;
            });

            if ($missing) {
                throw new \InvalidArgumentException(
                    'The assessment is incomplete. Please answer all required questions.'
                );
            }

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

                    if ($dimensionQuestions->isEmpty()) {
                        throw new \RuntimeException(
                            "Missing {$dimension} questions for {$code}."
                        );
                    }

                    $values = $dimensionQuestions->map(function ($question) use ($responses) {
                        return (float) $responses
                            ->get($question->id)
                            ->option
                            ->score_value;
                    });

                    $average = $values->avg();

                    $normalized = (($average - 1) / 4) * 100;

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
