<?php

namespace App\Http\Controllers\Api\Career;

use App\Http\Controllers\Controller;
use App\Http\Requests\OccupationRequest;
use App\Models\Occupation;
use Illuminate\Http\JsonResponse;

class OccupationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Occupations retrieved successfully.',
            'data' => Occupation::with('occupationalField')->paginate(15),
        ]);
    }

    public function store(OccupationRequest $request): JsonResponse
    {
        $occupation = Occupation::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Occupation created successfully.',
            'data' => $occupation,
        ], 201);
    }

    public function show(Occupation $occupation): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Occupation retrieved successfully.',
            'data' => $occupation->load('occupationalField'),
        ]);
    }

    public function update(OccupationRequest $request, Occupation $occupation): JsonResponse
    {
        $occupation->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Occupation updated successfully.',
            'data' => $occupation->fresh(),
        ]);
    }

    public function destroy(Occupation $occupation): JsonResponse
    {
        $occupation->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Occupation deleted successfully.',
        ]);
    }
}
