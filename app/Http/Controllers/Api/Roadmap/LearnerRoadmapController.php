<?php

namespace App\Http\Controllers\Api\Roadmap;

use App\Http\Controllers\Controller;
use App\Models\LearnerRoadmap;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LearnerRoadmapController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);
        $query = LearnerRoadmap::with([
            'evaluation',
            'roadmapTemplate.steps',
            'learnerRoadmapSteps',
        ]);

        if (!ApiAccess::isStaff($user)) {
            $query->whereHas('evaluation.assessmentSession.learner', function ($q) use ($user) {
                $q->where('users_id', $user?->id);
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmaps retrieved successfully.',
            'data' => $query->paginate(15),
        ]);
    }

    public function show(Request $request, LearnerRoadmap $learnerRoadmap): JsonResponse
    {
        $user = ApiAccess::user($request);
        $ownerId = $learnerRoadmap->evaluation?->assessmentSession?->learner?->users_id;

        if (!ApiAccess::isStaff($user) && $ownerId !== $user?->id) {
            return ApiAccess::forbidden();
        }
        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap retrieved successfully.',
            'data' => $learnerRoadmap->load([
                'evaluation',
                'roadmapTemplate.steps',
                'learnerRoadmapSteps',
            ]),
        ]);
    }
}
