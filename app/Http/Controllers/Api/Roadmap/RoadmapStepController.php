<?php

namespace App\Http\Controllers\Api\Roadmap;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoadmapStepRequest;
use App\Models\RoadmapStep;
use Illuminate\Http\JsonResponse;

class RoadmapStepController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Roadmap steps retrieved successfully.',
            'data' => RoadmapStep::with('roadmapTemplate')->paginate(15),
        ]);
    }

    public function store(RoadmapStepRequest $request): JsonResponse
    {
        $step = RoadmapStep::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Roadmap step created successfully.',
            'data' => $step,
        ], 201);
    }

    public function show(RoadmapStep $roadmapStep): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Roadmap step retrieved successfully.',
            'data' => $roadmapStep->load('roadmapTemplate'),
        ]);
    }

    public function update(
        RoadmapStepRequest $request,
        RoadmapStep $roadmapStep
    ): JsonResponse {
        $roadmapStep->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Roadmap step updated successfully.',
            'data' => $roadmapStep->fresh(),
        ]);
    }

    public function destroy(RoadmapStep $roadmapStep): JsonResponse
    {
        $roadmapStep->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Roadmap step deleted successfully.',
        ]);
    }
}
