<?php

namespace App\Http\Controllers\Api\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Recommendation;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);

        $query = Recommendation::with([
            'evaluation',
            'careerPathway',
        ]);

        if (!ApiAccess::isStaff($user)) {
            $query->whereHas('evaluation.assessmentSession.learner', function ($q) use ($user) {
                $q->where('users_id', $user?->id);
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Recommendations retrieved successfully.',
            'data' => $query->paginate(15),
        ]);
    }

    public function show(Request $request, Recommendation $recommendation): JsonResponse
    {
        $user = ApiAccess::user($request);

        $ownerId = $recommendation->evaluation?->assessmentSession?->learner?->users_id;

        if (!ApiAccess::isStaff($user) && $ownerId !== $user?->id) {
            return ApiAccess::forbidden();
        }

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
