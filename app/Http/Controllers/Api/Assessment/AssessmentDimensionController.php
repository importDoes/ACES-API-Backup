<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssessmentDimensionRequest;
use App\Models\AssessmentDimension;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class AssessmentDimensionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment dimensions retrieved successfully.',
            'data' => AssessmentDimension::with('indicators')->paginate(15),
        ]);
    }

    public function store(AssessmentDimensionRequest $request): JsonResponse
    {
        $dimension = AssessmentDimension::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment dimension created successfully.',
            'data' => $dimension,
        ], 201);
    }

    public function show(AssessmentDimension $assessmentDimension): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment dimension retrieved successfully.',
            'data' => $assessmentDimension->load('indicators.questions'),
        ]);
    }

    public function update(
        AssessmentDimensionRequest $request,
        AssessmentDimension $assessmentDimension
    ): JsonResponse {
        $assessmentDimension->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment dimension updated successfully.',
            'data' => $assessmentDimension->fresh(),
        ]);
    }

    public function destroy(AssessmentDimension $assessmentDimension): JsonResponse
    {
        try {
            $assessmentDimension->delete();
        } catch (QueryException) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete this assessment dimension because it is referenced by existing indicators or questions.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment dimension deleted successfully.',
        ]);
    }
}
