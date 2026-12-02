<?php

namespace App\Http\Controllers\Api\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\EvaluationScore;
use Illuminate\Http\JsonResponse;

class EvaluationScoreController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Evaluation scores retrieved successfully.',
            'data' => EvaluationScore::with([
                'evaluation',
                'assessmentIndicator',
            ])->paginate(15),
        ]);
    }

    public function show(EvaluationScore $evaluationScore): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Evaluation score retrieved successfully.',
            'data' => $evaluationScore->load([
                'evaluation',
                'assessmentIndicator',
            ]),
        ]);
    }
}
