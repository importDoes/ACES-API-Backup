<?php

namespace App\Http\Controllers\Api\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvaluationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);

        $query = Evaluation::with([
            'assessmentSession.learner',
            'careerPathway',
            'scores',
            'recommendations',
        ]);

        if (!ApiAccess::isStaff($user)) {
            $query->whereHas('assessmentSession.learner', function ($q) use ($user) {
                $q->where('users_id', $user?->id);
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Evaluations retrieved successfully.',
            'data' => $query->paginate(15),
        ]);
    }

    public function show(Request $request, Evaluation $evaluation): JsonResponse
    {
        $user = ApiAccess::user($request);

        $ownerId = $evaluation->assessmentSession?->learner?->users_id;

        if (!ApiAccess::isStaff($user) && $ownerId !== $user?->id) {
            return ApiAccess::forbidden();
        }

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
