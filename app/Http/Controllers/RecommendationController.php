<?php

namespace App\Http\Controllers\Api\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Recommendation;
use Illuminate\Http\JsonResponse;

class RecommendationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Recommendations retrieved successfully.',
            'data' => Recommendation::with([
                'evaluation',
                'careerPathway',
            ])->paginate(15),
        ]);
    }

    public function show(Recommendation $recommendation): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Recommendation retrieved successfully.',
            'data' => $recommendation->load([
                'evaluation',
                'careerPathway',
            ]),
        ]);
    }
}
