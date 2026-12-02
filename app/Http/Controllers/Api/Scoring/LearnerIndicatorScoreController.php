<?php

namespace App\Http\Controllers\Api\Scoring;

use App\Http\Controllers\Controller;
use App\Models\LearnerIndicatorScore;
use Illuminate\Http\JsonResponse;

class LearnerIndicatorScoreController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Learner indicator scores retrieved successfully.',
            'data' => LearnerIndicatorScore::with([
                'assessmentSession',
                'assessmentIndicator',
            ])->paginate(15),
        ]);
    }

    public function show(LearnerIndicatorScore $learnerIndicatorScore): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Learner indicator score retrieved successfully.',
            'data' => $learnerIndicatorScore->load([
                'assessmentSession',
                'assessmentIndicator',
            ]),
        ]);
    }
}
