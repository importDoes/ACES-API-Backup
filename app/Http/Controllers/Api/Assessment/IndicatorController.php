<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndicatorRequest;
use App\Models\Indicator;
use Illuminate\Http\JsonResponse;

class IndicatorController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment indicators retrieved successfully.',
            'data' => Indicator::with('dimension')->paginate(15),
        ]);
    }

    public function store(IndicatorRequest $request): JsonResponse
    {
        $indicator = Indicator::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment indicator created successfully.',
            'data' => $indicator,
        ], 201);
    }

    public function show(Indicator $assessmentIndicator): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment indicator retrieved successfully.',
            'data' => $assessmentIndicator->load(['dimension', 'questions']),
        ]);
    }

    public function update(
    IndicatorRequest $request,
    Indicator $assessmentIndicator
    ): JsonResponse {
        $assessmentIndicator->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment indicator updated successfully.',
            'data' => $assessmentIndicator->fresh(),
        ]);
    }

    public function destroy(Indicator $assessmentIndicator): JsonResponse
    {
        $assessmentIndicator->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment indicator deleted successfully.',
        ]);
    }
}
