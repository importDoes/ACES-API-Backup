<?php

namespace App\Http\Controllers\Api\Career;

use App\Http\Controllers\Controller;
use App\Http\Requests\CareerPathwayRequest;
use App\Models\CareerPathway;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class CareerPathwayController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Career pathways retrieved successfully.',
            'data' => CareerPathway::where('is_active', true)->paginate(15),
        ]);
    }

    public function store(CareerPathwayRequest $request): JsonResponse
    {
        $pathway = CareerPathway::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Career pathway created successfully.',
            'data' => $pathway,
        ], 201);
    }

    public function show(CareerPathway $careerPathway): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Career pathway retrieved successfully.',
            'data' => $careerPathway->load([
                'criteria.indicator',
            ]),
        ]);
    }

    public function update(
        CareerPathwayRequest $request,
        CareerPathway $careerPathway
    ): JsonResponse {
        $careerPathway->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Career pathway updated successfully.',
            'data' => $careerPathway->fresh(),
        ]);
    }

    public function destroy(CareerPathway $careerPathway): JsonResponse
    {
        try {
            $careerPathway->delete();
        } catch (QueryException) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete this career pathway because it is referenced by existing records.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Career pathway deleted successfully.',
        ]);
    }
}
