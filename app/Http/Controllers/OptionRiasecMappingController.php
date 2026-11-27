<?php

namespace App\Http\Controllers\Api\Scoring;

use App\Http\Controllers\Controller;
use App\Http\Requests\OptionRiasecIndicatorScoreRequest;
use App\Models\OptionRiasecIndicatorScore;
use Illuminate\Http\JsonResponse;

class OptionRiasecMappingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Option indicator scores retrieved successfully.',
            'data' => OptionRiasecIndicatorScore::with([
                'assessmentOption',
                'assessmentIndicator',
            ])->paginate(15),
        ]);
    }

    public function store(OptionRiasecIndicatorScoreRequest $request): JsonResponse
    {
        $score = OptionRiasecIndicatorScore::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Option indicator score created successfully.',
            'data' => $score,
        ], 201);
    }

    public function show(OptionRiasecIndicatorScore $optionRiasecIndicatorScore): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Option indicator score retrieved successfully.',
            'data' => $optionRiasecIndicatorScore->load([
                'assessmentOption',
                'assessmentIndicator',
            ]),
        ]);
    }

    public function update(
        OptionRiasecIndicatorScoreRequest $request,
        OptionRiasecIndicatorScore $optionRiasecIndicatorScore
    ): JsonResponse {
        $optionRiasecIndicatorScore->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Option indicator score updated successfully.',
            'data' => $optionRiasecIndicatorScore->fresh(),
        ]);
    }

    public function destroy(OptionRiasecIndicatorScore $optionRiasecIndicatorScore): JsonResponse
    {
        $optionRiasecIndicatorScore->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Option indicator score deleted successfully.',
        ]);
    }
}
