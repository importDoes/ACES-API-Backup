<?php

namespace App\Http\Controllers\Api\Roadmap;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoadmapTemplateRequest;
use App\Models\RoadmapTemplate;
use Illuminate\Http\JsonResponse;

class RoadmapTemplateController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Roadmap templates retrieved successfully.',
            'data' => RoadmapTemplate::with([
                'careerPathway',
                'steps',
            ])->paginate(15),
        ]);
    }

    public function store(RoadmapTemplateRequest $request): JsonResponse
    {
        $template = RoadmapTemplate::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Roadmap template created successfully.',
            'data' => $template,
        ], 201);
    }

    public function show(RoadmapTemplate $roadmapTemplate): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Roadmap template retrieved successfully.',
            'data' => $roadmapTemplate->load([
                'careerPathway',
                'steps',
            ]),
        ]);
    }

    public function update(
        RoadmapTemplateRequest $request,
        RoadmapTemplate $roadmapTemplate
    ): JsonResponse {
        $roadmapTemplate->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Roadmap template updated successfully.',
            'data' => $roadmapTemplate->fresh(),
        ]);
    }

    public function destroy(RoadmapTemplate $roadmapTemplate): JsonResponse
    {
        $roadmapTemplate->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Roadmap template deleted successfully.',
        ]);
    }
}
