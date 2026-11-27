<?php

namespace App\Http\Controllers\Api\Roadmap;

use App\Http\Controllers\Controller;
use App\Http\Requests\LearnerRoadmapStepRequest;
use App\Models\LearnerRoadmapStep;
use Illuminate\Http\JsonResponse;

class LearnerRoadmapStepController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap steps retrieved successfully.',
            'data' => LearnerRoadmapStep::with([
                'learnerRoadmap',
                'roadmapStep',
            ])->paginate(15),
        ]);
    }

    public function store(LearnerRoadmapStepRequest $request): JsonResponse
    {
        $step = LearnerRoadmapStep::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step created successfully.',
            'data' => $step,
        ], 201);
    }

    public function show(LearnerRoadmapStep $learnerRoadmapStep): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step retrieved successfully.',
            'data' => $learnerRoadmapStep->load([
                'learnerRoadmap',
                'roadmapStep',
            ]),
        ]);
    }

    public function update(
        LearnerRoadmapStepRequest $request,
        LearnerRoadmapStep $learnerRoadmapStep
    ): JsonResponse {
        $learnerRoadmapStep->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step updated successfully.',
            'data' => $learnerRoadmapStep->fresh(),
        ]);
    }

    public function destroy(LearnerRoadmapStep $learnerRoadmapStep): JsonResponse
    {
        $learnerRoadmapStep->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step deleted successfully.',
        ]);
    }
}
