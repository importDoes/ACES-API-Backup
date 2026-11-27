<?php

namespace App\Http\Controllers\Api\Scoring;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndicatorRiasecMappingRequest;
use App\Models\IndicatorRiasecMapping;
use Illuminate\Http\JsonResponse;

class IndicatorRiasecMappingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'RIASEC mappings retrieved successfully.',
            'data' => IndicatorRiasecMapping::with([
                'assessmentIndicator',
                'riasecType',
            ])->paginate(15),
        ]);
    }

    public function store(IndicatorRiasecMappingRequest $request): JsonResponse
    {
        $mapping = IndicatorRiasecMapping::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'RIASEC mapping created successfully.',
            'data' => $mapping,
        ], 201);
    }

    public function show(IndicatorRiasecMapping $indicatorRiasecMapping): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'RIASEC mapping retrieved successfully.',
            'data' => $indicatorRiasecMapping->load([
                'assessmentIndicator',
                'riasecType',
            ]),
        ]);
    }

    public function update(
        IndicatorRiasecMappingRequest $request,
        IndicatorRiasecMapping $indicatorRiasecMapping
    ): JsonResponse {
        $indicatorRiasecMapping->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'RIASEC mapping updated successfully.',
            'data' => $indicatorRiasecMapping->fresh(),
        ]);
    }

    public function destroy(IndicatorRiasecMapping $indicatorRiasecMapping): JsonResponse
    {
        $indicatorRiasecMapping->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'RIASEC mapping deleted successfully.',
        ]);
    }
}
