<?php

namespace App\Http\Controllers\Api\Career;

use App\Http\Controllers\Controller;
use App\Http\Requests\PathwayCriteriaRequest;
use App\Models\PathwayCriteria;
use Illuminate\Http\JsonResponse;

class PathwayCriteriaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Pathway criteria retrieved successfully.',
            'data' => PathwayCriteria::with([
                'careerPathway',
                'assessmentIndicator',
            ])->paginate(15),
        ]);
    }

    public function store(PathwayCriteriaRequest $request): JsonResponse
    {
        $criterion = PathwayCriteria::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Pathway criterion created successfully.',
            'data' => $criterion,
        ], 201);
    }

    public function show(PathwayCriteria $pathwayCriterion): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Pathway criterion retrieved successfully.',
            'data' => $pathwayCriterion->load([
                'careerPathway',
                'assessmentIndicator',
            ]),
        ]);
    }

    public function update(
        PathwayCriteriaRequest $request,
        PathwayCriteria $pathwayCriterion
    ): JsonResponse {
        $pathwayCriterion->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Pathway criterion updated successfully.',
            'data' => $pathwayCriterion->fresh(),
        ]);
    }

    public function destroy(PathwayCriteria $pathwayCriterion): JsonResponse
    {
        $pathwayCriterion->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Pathway criterion deleted successfully.',
        ]);
    }
}
