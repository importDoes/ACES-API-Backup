<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssessmentOptionRequest;
use App\Models\AssessmentOption;
use Illuminate\Http\JsonResponse;

class AssessmentOptionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment options retrieved successfully.',
            'data' => AssessmentOption::with('question')->paginate(15),
        ]);
    }

    public function store(AssessmentOptionRequest $request): JsonResponse
    {
        $option = AssessmentOption::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment option created successfully.',
            'data' => $option,
        ], 201);
    }

    public function show(AssessmentOption $assessmentOption): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment option retrieved successfully.',
            'data' => $assessmentOption->load('question'),
        ]);
    }

    public function update(
        AssessmentOptionRequest $request,
        AssessmentOption $assessmentOption
    ): JsonResponse {
        $assessmentOption->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment option updated successfully.',
            'data' => $assessmentOption->fresh(),
        ]);
    }

    public function destroy(AssessmentOption $assessmentOption): JsonResponse
    {
        $assessmentOption->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment option deleted successfully.',
        ]);
    }
}
