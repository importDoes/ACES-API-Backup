<?php

namespace App\Http\Controllers\Api\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\EvaluationScore;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvaluationScoreController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);

        $query = EvaluationScore::with([
            'evaluation',
            'assessmentIndicator',
        ]);

        if (!ApiAccess::isStaff($user)) {
            $query->whereHas('evaluation.assessmentSession.learner', function ($q) use ($user) {
                $q->where('users_id', $user?->id);
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Evaluation scores retrieved successfully.',
            'data' => $query->paginate(15),
        ]);
    }

    public function show(Request $request, EvaluationScore $evaluationScore): JsonResponse
    {
        $user = ApiAccess::user($request);

        $ownerId = $evaluationScore->evaluation?->assessmentSession?->learner?->users_id;

        if (!ApiAccess::isStaff($user) && $ownerId !== $user?->id) {
            return ApiAccess::forbidden();
        }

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
