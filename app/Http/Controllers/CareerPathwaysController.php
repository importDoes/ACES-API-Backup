<?php

namespace App\Http\Controllers\Api\Career;

use App\Http\Controllers\Controller;
use App\Http\Requests\CareerPathwayRequest;
use App\Models\CareerPathway;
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
                'criteria',
                'occupationalFields',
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
        $careerPathway->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Career pathway deleted successfully.',
        ]);
    }
}
