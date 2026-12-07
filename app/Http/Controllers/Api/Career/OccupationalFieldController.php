<?php

namespace App\Http\Controllers\Api\Career;

use App\Http\Controllers\Controller;
use App\Http\Requests\OccupationalFieldRequest;
use App\Models\OccupationalField;
use Illuminate\Http\JsonResponse;

class OccupationalFieldController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Occupational fields retrieved successfully.',
            'data' => OccupationalField::with('occupations')->paginate(15),
        ]);
    }

    public function store(OccupationalFieldRequest $request): JsonResponse
    {
        $field = OccupationalField::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Occupational field created successfully.',
            'data' => $field,
        ], 201);
    }

    public function show(OccupationalField $occupationalField): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Occupational field retrieved successfully.',
            'data' => $occupationalField->load('occupations'),
        ]);
    }

    public function update(
        OccupationalFieldRequest $request,
        OccupationalField $occupationalField
    ): JsonResponse {
        $occupationalField->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Occupational field updated successfully.',
            'data' => $occupationalField->fresh(),
        ]);
    }

    public function destroy(OccupationalField $occupationalField): JsonResponse
    {
        $occupationalField->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Occupational field deleted successfully.',
        ]);
    }
}
