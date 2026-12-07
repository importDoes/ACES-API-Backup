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
}
