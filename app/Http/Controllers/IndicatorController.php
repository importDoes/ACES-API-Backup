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

    public function show(Indicator $indicator): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment indicator retrieved successfully.',
            'data' => $indicator->load(['dimension', 'questions']),
        ]);
    }

    public function update(
        IndicatorRequest $request,
        Indicator $indicator
    ): JsonResponse {
        $indicator->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment indicator updated successfully.',
            'data' => $indicator->fresh(),
        ]);
    }

    public function destroy(Indicator $indicator): JsonResponse
    {
        $indicator->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment indicator deleted successfully.',
        ]);
    }
}
