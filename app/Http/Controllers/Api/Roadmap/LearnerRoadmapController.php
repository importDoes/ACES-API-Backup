<?php

namespace App\Http\Controllers\Api\Roadmap;

use App\Http\Controllers\Controller;
use App\Models\LearnerRoadmap;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LearnerRoadmapController extends Controller
{
    /**
     * Display learner roadmaps.
     * Staff can view all records.
     * Students can only view their own records.
     */
    public function index(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);

        if (!$user) {
            return ApiAccess::forbidden('Unauthenticated.');
        }

        $query = LearnerRoadmap::query()
            ->with([
                'evaluation',
                'routeEvaluation.session',
                'routeEvaluation.recommendedRoute',
                'routeEvaluation.dimensionScores',
                'routeEvaluation.aiContent',
                'roadmapTemplate.careerPathway',
                'roadmapTemplate.recommendationRoute',
                'roadmapTemplate.steps',
                'steps.roadmapStep',
            ]);

        if (ApiAccess::isTeacher($user)) {
            $advisoryLearnerIds = ApiAccess::advisoryLearnerIds($user);
            if (empty($advisoryLearnerIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('routeEvaluation.session', function ($sessionQuery) use ($advisoryLearnerIds) {
                    $sessionQuery->whereIn('learner_id', $advisoryLearnerIds);
                });
            }
        } elseif (!ApiAccess::isStaff($user)) {
            $query->where(function ($ownershipQuery) use ($user) {
                // Legacy roadmap ownership.
                $ownershipQuery->whereHas(
                    'evaluation.assessmentSession.learner',
                    function ($learnerQuery) use ($user) {
                        $learnerQuery->where('users_id', $user->id);
                    }
                );

                // New route-assessment roadmap ownership.
                $ownershipQuery->orWhereHas(
                    'routeEvaluation.session.learner',
                    function ($learnerQuery) use ($user) {
                        $learnerQuery->where('users_id', $user->id);
                    }
                );
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmaps retrieved successfully.',
            'data' => $query->paginate(15),
        ]);
    }

    /**
     * Display a specific learner roadmap.
     */
    public function show(
        Request $request,
        LearnerRoadmap $learnerRoadmap
    ): JsonResponse {
        $user = ApiAccess::user($request);

        if (!$user) {
            return ApiAccess::forbidden('Unauthenticated.');
        }

        if (ApiAccess::isTeacher($user)) {
            $advisoryLearnerIds = ApiAccess::advisoryLearnerIds($user);
            if (empty($advisoryLearnerIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('routeEvaluation.session', function ($sessionQuery) use ($advisoryLearnerIds) {
                    $sessionQuery->whereIn('learner_id', $advisoryLearnerIds);
                });
            }
        } elseif (!ApiAccess::isStaff($user)) {
            $isOwner = LearnerRoadmap::query()
                ->whereKey($learnerRoadmap->getKey())
                ->where(function ($ownershipQuery) use ($user) {
                    $ownershipQuery->whereHas(
                        'evaluation.assessmentSession.learner',
                        function ($learnerQuery) use ($user) {
                            $learnerQuery->where('users_id', $user->id);
                        }
                    );

                    $ownershipQuery->orWhereHas(
                        'routeEvaluation.session.learner',
                        function ($learnerQuery) use ($user) {
                            $learnerQuery->where('users_id', $user->id);
                        }
                    );
                })
                ->exists();

            if (!$isOwner) {
                return ApiAccess::forbidden(
                    'You are not authorized to access this learner roadmap.'
                );
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap retrieved successfully.',
            'data' => $learnerRoadmap->load([
                'evaluation',
                'routeEvaluation.session',
                'routeEvaluation.recommendedRoute',
                'routeEvaluation.dimensionScores',
                'routeEvaluation.aiContent',
                'roadmapTemplate.careerPathway',
                'roadmapTemplate.recommendationRoute',
                'roadmapTemplate.steps',
                'steps.roadmapStep',
            ]),
        ]);
    }
}
