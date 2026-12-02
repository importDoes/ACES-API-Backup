<?php

namespace App\Http\Controllers\Api\Scoring;

use App\Http\Controllers\Controller;
use App\Http\Requests\RiasecTypeRequest;
use App\Models\RiasecType;
use Illuminate\Http\JsonResponse;

class RiasecTypeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'RIASEC types retrieved successfully.',
            'data' => RiasecType::with('indicatorMappings')->paginate(15),
        ]);
    }

    public function store(RiasecTypeRequest $request): JsonResponse
    {
        $type = RiasecType::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'RIASEC type created successfully.',
            'data' => $type,
        ], 201);
    }

    public function show(RiasecType $riasecType): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'RIASEC type retrieved successfully.',
            'data' => $riasecType->load('indicatorMappings'),
        ]);
    }

    public function update(RiasecTypeRequest $request, RiasecType $riasecType): JsonResponse
    {
        $riasecType->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'RIASEC type updated successfully.',
            'data' => $riasecType->fresh(),
        ]);
    }

    public function destroy(RiasecType $riasecType): JsonResponse
    {
        $riasecType->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'RIASEC type deleted successfully.',
        ]);
    }
}
