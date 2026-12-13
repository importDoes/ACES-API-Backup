<?php

namespace App\Services\AI;

use App\Models\RouteEvaluation;
use App\Services\OccupationMatchingService;
use RuntimeException;

class AIRecommendationService
{
    public function __construct(
        protected AIProviderInterface $provider
    ) {
    }

    /**
     * Generate AI-supported recommendation content.
     *
     * Laravel's deterministic evaluation remains authoritative.
     */
    public function generate(RouteEvaluation $evaluation, ?array $matchedOccupations = null): array
    {
        if ($evaluation->riasec_profile) {
            return $this->generateRiasec($evaluation, $matchedOccupations);
        }

        $evaluation->loadMissing([
            'session.responses.question',
            'session.responses.option',
            'recommendedRoute',
            'dimensionScores.recommendationRoute',
            'learnerRoadmap.steps',
            'learnerRoadmap.roadmapTemplate',
        ]);

        // AI generation is only applicable to clear recommendations.
        if (
            $evaluation->evaluation_status !== 'recommended' ||
            !$evaluation->recommendedRoute
        ) {
            throw new RuntimeException(
                'AI generation requires a clear route recommendation.'
            );
        }

        if (!$evaluation->learnerRoadmap) {
            throw new RuntimeException(
                'A learner roadmap is required for AI generation.'
            );
        }

        // Prepare assessment responses without learner identifiers.
        $responses = $evaluation->session->responses
            ->filter(function ($response) {
                return $response->question && $response->option;
            })
            ->map(function ($response) {
                return [
                    'dimension' => $response->question->dimension_code,
                    'question' => $response->question->question_text,
                    'selected_answer' => $response->option->option_label,
                ];
            })
            ->values()
            ->all();

        // Include deterministic dimension scores for explanation.
        $dimensionScores = $evaluation->dimensionScores
            ->map(function ($score) {
                return [
                    'route' => $score->recommendationRoute?->name,
                    'dimension' => $score->dimension_code,
                    'raw_score' => (float) $score->raw_score,
                    'weight' => (float) $score->weight,
                    'weighted_score' => (float) $score->weighted_score,
                ];
            })
            ->values()
            ->all();

        // Include the existing roadmap as the basis for suggestions.
        $roadmap = $evaluation->learnerRoadmap;

        $roadmapSteps = $roadmap->steps
            ->sortBy('step_number')
            ->map(function ($step) {
                return [
                    'step_number' => $step->step_number,
                    'title' => $step->title,
                    'description' => $step->description,
                ];
            })
            ->values()
            ->all();

        $context = [
            'evaluation' => [
                'status' => $evaluation->evaluation_status,
                'recommended_route' => [
                    'code' => $evaluation->recommendedRoute->code,
                    'name' => $evaluation->recommendedRoute->name,
                    'description' => $evaluation->recommendedRoute->description,
                ],
                'skillup_score' => (float) $evaluation->skillup_score,
                'careerpath_score' => (float) $evaluation->careerpath_score,
                'score_difference' => (float) $evaluation->score_difference,
                'deterministic_explanation' => $evaluation->explanation,
            ],
            'dimension_scores' => $dimensionScores,
            'assessment_responses' => $responses,
            'existing_roadmap' => [
                'title' => $roadmap->roadmapTemplate?->title,
                'steps' => $roadmapSteps,
            ],
        ];

        return $this->provider->generate($context);
    }

    private function generateRiasec(RouteEvaluation $evaluation, ?array $matchedOccupations = null): array
    {
        $evaluation->loadMissing(['dimensionScores']);

        $dimensionScores = $evaluation->dimensionScores
            ->map(fn ($score) => [
                'dimension' => $score->dimension_code,
                'raw_score' => (float) $score->raw_score,
                'weighted_score' => (float) $score->weighted_score,
            ])
            ->values()
            ->all();

        $occupations = $matchedOccupations
            ?? app(OccupationMatchingService::class)->match($evaluation)->all();

        $context = [
            'riasec_profile' => $evaluation->riasec_profile,
            'dimension_scores' => $dimensionScores,
            'matched_occupations' => $occupations,
        ];

        return $this->provider->generate($context);
    }
}
