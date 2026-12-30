<?php

namespace App\Services;

use App\Models\LearnerRoadmap;
use App\Models\RouteEvaluation;
use App\Models\RoadmapTemplate;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RouteRoadmapGenerationService
{
    public function generate(RouteEvaluation $evaluation): ?LearnerRoadmap
    {
        return DB::transaction(function () use ($evaluation) {
            // Lock the evaluation to prevent duplicate generation
            // if two requests attempt to generate the same roadmap.
            $evaluation = RouteEvaluation::query()
                ->lockForUpdate()
                ->findOrFail($evaluation->id);

            // Only generate a roadmap for a clear recommendation.
            if (
                $evaluation->evaluation_status !== 'recommended' ||
                !$evaluation->recommended_route_id
            ) {
                return null;
            }

            // Return the existing roadmap if one was already generated.
            $existingRoadmap = LearnerRoadmap::where(
                'route_evaluation_id',
                $evaluation->id
            )->with('steps')->first();

            if ($existingRoadmap) {
                return $existingRoadmap;
            }

            $template = RoadmapTemplate::query()
                ->where(
                    'recommendation_route_id',
                    $evaluation->recommended_route_id
                )
                ->where('is_active', true)
                ->with(['steps' => fn ($query) => $query->orderBy('step_number')])
                ->first();

            if (!$template) {
                throw new RuntimeException(
                    'No active roadmap template exists for the recommended route.'
                );
            }

            if ($template->steps->isEmpty()) {
                throw new RuntimeException(
                    'The selected roadmap template has no steps.'
                );
            }

            $roadmap = LearnerRoadmap::create([
                'evaluation_id' => null,
                'route_evaluation_id' => $evaluation->id,
                'roadmap_template_id' => $template->id,
                'status' => 'active',
                'started_at' => now()->toDateString(),
            ]);

            $steps = $template->steps->map(function ($step) {
                return [
                    'roadmap_step_id' => $step->id,
                    'title' => $step->title,
                    'description' => $step->description,
                    'step_number' => $step->step_number,
                    'status' => 'pending',
                ];
            })->all();

            $roadmap->steps()->createMany($steps);

            return $roadmap->load('steps', 'roadmapTemplate.recommendationRoute');
        });
    }

    public function generateForRiasec(RouteEvaluation $evaluation, string $onetSocCode): LearnerRoadmap
    {
        return DB::transaction(function () use ($evaluation, $onetSocCode) {
            $evaluation = RouteEvaluation::query()
                ->lockForUpdate()
                ->findOrFail($evaluation->id);

            if (!$evaluation->riasec_profile || $evaluation->evaluation_status !== 'completed') {
                throw new \InvalidArgumentException(
                    'A completed RIASEC evaluation is required before generating a career roadmap.'
                );
            }

            $topFive = app(OccupationMatchingService::class)->match($evaluation, 5);
            $matched = $topFive->firstWhere('onet_soc_code', $onetSocCode);

            if (!$matched) {
                throw new \InvalidArgumentException(
                    'The selected occupation is not among your Top 5 career matches for this evaluation.'
                );
            }

            $existingRoadmap = LearnerRoadmap::where('route_evaluation_id', $evaluation->id)
                ->where(function ($query) use ($onetSocCode, $evaluation) {
                    $query->where('selected_onet_soc_code', $onetSocCode);
                    if ($evaluation->selected_onet_soc_code === $onetSocCode) {
                        $query->orWhereNull('selected_onet_soc_code');
                    }
                })
                ->with('steps')
                ->first();

            $evaluation->update(['selected_onet_soc_code' => $onetSocCode]);

            if ($existingRoadmap) {
                if ($existingRoadmap->selected_onet_soc_code === null) {
                    $existingRoadmap->update(['selected_onet_soc_code' => $onetSocCode]);
                } else {
                    $existingRoadmap->touch();
                }
                return $existingRoadmap;
            }

            $template = RoadmapTemplate::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->first();

            if (!$template) {
                throw new RuntimeException('No active roadmap template exists.');
            }

            $roadmap = LearnerRoadmap::create([
                'evaluation_id' => null,
                'route_evaluation_id' => $evaluation->id,
                'selected_onet_soc_code' => $onetSocCode,
                'roadmap_template_id' => $template->id,
                'status' => 'active',
                'started_at' => now()->toDateString(),
            ]);

            $tasks = collect($matched['tasks'] ?? [])
                ->take(3)
                ->pluck('task')
                ->filter()
                ->values();

            $taskSummary = $tasks->isNotEmpty()
                ? 'Focus on core tasks such as: ' . $tasks->implode('; ') . '.'
                : 'Review the core responsibilities and daily tasks of this occupation.';

            $steps = [
                [
                    'roadmap_step_id' => null,
                    'step_number' => 1,
                    'title' => "Explore {$matched['title']} ({$onetSocCode})",
                    'description' => $matched['description'] ?: "Review the overview and work context for {$matched['title']}.",
                    'status' => 'pending',
                ],
                [
                    'roadmap_step_id' => null,
                    'step_number' => 2,
                    'title' => "Connect Your {$evaluation->riasec_profile} Interests",
                    'description' => "Reflect on how your {$evaluation->riasec_profile} RIASEC profile aligns with {$matched['title']} ({$matched['similarity_score']}% match).",
                    'status' => 'pending',
                ],
                [
                    'roadmap_step_id' => null,
                    'step_number' => 3,
                    'title' => 'Study Core Occupational Tasks',
                    'description' => $taskSummary,
                    'status' => 'pending',
                ],
                [
                    'roadmap_step_id' => null,
                    'step_number' => 4,
                    'title' => 'Build Foundational Skills & Competencies',
                    'description' => "Identify practical skills and learning activities that support the core tasks of {$matched['title']}.",
                    'status' => 'pending',
                ],
                [
                    'roadmap_step_id' => null,
                    'step_number' => 5,
                    'title' => 'Prepare Career & Portfolio Documents',
                    'description' => "Prepare a resume or skills portfolio highlighting strengths relevant to {$matched['title']}.",
                    'status' => 'pending',
                ],
                [
                    'roadmap_step_id' => null,
                    'step_number' => 6,
                    'title' => 'Track Readiness & Next Steps',
                    'description' => 'Review your completed preparation steps and discuss your career plan with guidance personnel.',
                    'status' => 'pending',
                ],
            ];

            $roadmap->steps()->createMany($steps);

            return $roadmap->load('steps', 'routeEvaluation.aiContent');
        });
    }
}
