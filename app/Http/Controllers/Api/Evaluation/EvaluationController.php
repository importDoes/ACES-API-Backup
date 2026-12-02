<?php

namespace App\Http\Controllers\Api\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use Illuminate\Http\JsonResponse;

class EvaluationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Evaluations retrieved successfully.',
            'data' => Evaluation::with([
                'assessmentSession.learner',
                'careerPathway',
                'scores',
                'recommendations',
            ])->paginate(15),
        ]);
    }

    public function show(Evaluation $evaluation): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Evaluation retrieved successfully.',
            'data' => $evaluation->load([
                'assessmentSession.learner',
                'careerPathway',
                'scores.assessmentIndicator',
                'recommendations.careerPathway',
                'guidanceReview',
                'learnerRoadmap',
            ]),
        ]);
    }
}
