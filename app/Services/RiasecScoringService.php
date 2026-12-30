<?php

namespace App\Services;

use App\Models\RouteAssessmentQuestion;
use App\Models\RouteAssessmentSession;
use App\Models\RouteDimensionScore;
use App\Models\RouteEvaluation;
use Illuminate\Support\Facades\DB;

class RiasecScoringService
{
    public const DIMENSIONS = ['R', 'I', 'A', 'S', 'E', 'C'];

    public const QUESTIONS_PER_DIMENSION = 5;

    public const TOTAL_QUESTIONS = 30;

    public function evaluate(int $sessionId): RouteEvaluation
    {
        return DB::transaction(function () use ($sessionId) {
            $session = RouteAssessmentSession::with([
                'responses.option',
                'responses.question',
            ])->findOrFail($sessionId);

            $questions = RouteAssessmentQuestion::whereIn('dimension_code', self::DIMENSIONS)
                ->where('is_active', true)
                ->where('is_required', true)
                ->orderBy('order_number')
                ->get();

            if ($questions->count() !== self::TOTAL_QUESTIONS) {
                throw new \RuntimeException(
                    'RIASEC assessment must have exactly 30 active required questions.'
                );
            }

            foreach (self::DIMENSIONS as $dimension) {
                if ($questions->where('dimension_code', $dimension)->count() !== self::QUESTIONS_PER_DIMENSION) {
                    throw new \RuntimeException(
                        "RIASEC dimension {$dimension} must have exactly 5 active questions."
                    );
                }
            }

            $activeQuestionIds = $questions->pluck('id')->all();
            $sessionResponses = $session->responses;

            // Reject duplicate responses for the same question.
            $questionCounts = $sessionResponses
                ->pluck('route_assessment_question_id')
                ->countBy();

            foreach ($questionCounts as $qId => $count) {
                if ($count > 1) {
                    throw new \InvalidArgumentException(
                        "Duplicate response detected for question ID {$qId}."
                    );
                }
            }

            // Ensure every response belongs to a valid active RIASEC question.
            foreach ($sessionResponses as $response) {
                if (!in_array((int) $response->route_assessment_question_id, $activeQuestionIds, true)) {
                    throw new \InvalidArgumentException(
                        "Response references an invalid or inactive question ID {$response->route_assessment_question_id}."
                    );
                }
            }

            $responses = $sessionResponses->keyBy('route_assessment_question_id');

            if ($responses->count() !== self::TOTAL_QUESTIONS) {
                throw new \InvalidArgumentException(
                    'The assessment is incomplete. Please answer all 30 required questions.'
                );
            }

            foreach ($questions as $question) {
                $response = $responses->get($question->id);

                if (!$response || !$response->option) {
                    throw new \InvalidArgumentException(
                        'The assessment is incomplete. Please answer all 30 required questions.'
                    );
                }

                if ((int) $response->option->route_assessment_question_id !== (int) $question->id) {
                    throw new \RuntimeException(
                        "Invalid option-question relationship for question ID {$question->id}."
                    );
                }

                $score = $response->option->score_value;

                if ($score < 0 || $score > 4) {
                    throw new \InvalidArgumentException(
                        "Invalid RIASEC score value {$score} for question ID {$question->id}. Expected 0 to 4."
                    );
                }
            }

            $evaluation = RouteEvaluation::updateOrCreate(
                ['route_assessment_session_id' => $session->id],
                [
                    'evaluation_status' => 'pending',
                    'recommended_route_id' => null,
                    'riasec_profile' => null,
                    'evaluated_at' => null,
                ]
            );

            $evaluation->dimensionScores()->delete();
            $evaluation->recommendations()->delete();

            $dimensionScores = [];
            $routeId = $questions->first()->recommendation_route_id;

            foreach (self::DIMENSIONS as $dimension) {
                $dimensionQuestions = $questions->where('dimension_code', $dimension);

                $sum = $dimensionQuestions->sum(function ($question) use ($responses) {
                    return (int) $responses->get($question->id)->option->score_value;
                });

                $dimensionScores[$dimension] = $sum;

                RouteDimensionScore::create([
                    'route_evaluation_id' => $evaluation->id,
                    'recommendation_route_id' => $routeId,
                    'dimension_code' => $dimension,
                    'raw_score' => $sum,
                    'weight' => 0,
                    'weighted_score' => round(($sum / 20) * 100, 2),
                ]);
            }

            // Sort dimensions by score descending; tie-break deterministically by canonical R-I-A-S-E-C order.
            $canonicalOrder = array_flip(self::DIMENSIONS);
            $rankedDimensions = self::DIMENSIONS;

            usort($rankedDimensions, function (string $a, string $b) use ($dimensionScores, $canonicalOrder) {
                $scoreCmp = $dimensionScores[$b] <=> $dimensionScores[$a];
                if ($scoreCmp !== 0) {
                    return $scoreCmp;
                }

                return $canonicalOrder[$a] <=> $canonicalOrder[$b];
            });

            $profile = implode('-', array_slice($rankedDimensions, 0, 3));

            $evaluation->update([
                'evaluation_status' => 'completed',
                'riasec_profile' => $profile,
                'instrument_version' => 'riasec-30-v1',
                'scoring_version' => 'riasec-sum20-cosine-v1',
                'evaluated_at' => now(),
            ]);

            return $evaluation->load('dimensionScores');
        });
    }
}
