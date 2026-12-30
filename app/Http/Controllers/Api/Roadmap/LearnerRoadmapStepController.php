<?php

namespace App\Http\Controllers\Api\Roadmap;

use App\Http\Controllers\Controller;
use App\Http\Requests\LearnerRoadmapStepRequest;
use App\Models\LearnerRoadmap;
use App\Models\LearnerRoadmapStep;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LearnerRoadmapStepController extends Controller
{
    /**
     * Check whether the learner owns the roadmap step.
     * Supports both legacy and route-based evaluations.
     */
    private function canAccessStep(
        LearnerRoadmapStep $step,
        $user
    ): bool {
        return LearnerRoadmap::query()
            ->whereKey($step->learner_roadmap_id)
            ->where(function ($query) use ($user) {
                $query->whereHas(
                    'evaluation.assessmentSession.learner',
                    fn ($learnerQuery) =>
                        $learnerQuery->where('users_id', $user->id)
                );

                $query->orWhereHas(
                    'routeEvaluation.session.learner',
                    fn ($learnerQuery) =>
                        $learnerQuery->where('users_id', $user->id)
                );
            })
            ->exists();
    }

    private function isAdvisoryRoadmap(int $learnerRoadmapId, $user): bool
    {
        $advisoryLearnerIds = ApiAccess::advisoryLearnerIds($user);
        if (empty($advisoryLearnerIds)) {
            return false;
        }

        return LearnerRoadmap::query()
            ->whereKey($learnerRoadmapId)
            ->where(function ($query) use ($advisoryLearnerIds) {
                $query->whereHas(
                    'evaluation.assessmentSession',
                    fn ($q) => $q->whereIn('learner_id', $advisoryLearnerIds)
                )->orWhereHas(
                    'routeEvaluation.session',
                    fn ($q) => $q->whereIn('learner_id', $advisoryLearnerIds)
                );
            })
            ->exists();
    }

    /**
     * Display roadmap steps.
     */
    public function index(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);

        if (!$user) {
            return ApiAccess::forbidden('Unauthenticated.');
        }

        $query = LearnerRoadmapStep::with([
            'learnerRoadmap.routeEvaluation.recommendedRoute',
            'learnerRoadmap.roadmapTemplate',
            'roadmapStep',
        ]);

        if (ApiAccess::isTeacher($user)) {
            $advisoryLearnerIds = ApiAccess::advisoryLearnerIds($user);
            if (empty($advisoryLearnerIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('learnerRoadmap', function ($roadmapQuery) use ($advisoryLearnerIds) {
                    $roadmapQuery->where(function ($q) use ($advisoryLearnerIds) {
                        $q->whereHas('evaluation.assessmentSession', fn ($sq) => $sq->whereIn('learner_id', $advisoryLearnerIds))
                          ->orWhereHas('routeEvaluation.session', fn ($sq) => $sq->whereIn('learner_id', $advisoryLearnerIds));
                    });
                });
            }
        } elseif (!ApiAccess::isStaff($user)) {
            $query->whereHas(
                'learnerRoadmap',
                function ($roadmapQuery) use ($user) {
                    $roadmapQuery->where(function ($ownershipQuery) use ($user) {
                        $ownershipQuery->whereHas(
                            'evaluation.assessmentSession.learner',
                            fn ($learnerQuery) =>
                                $learnerQuery->where('users_id', $user->id)
                        );

                        $ownershipQuery->orWhereHas(
                            'routeEvaluation.session.learner',
                            fn ($learnerQuery) =>
                                $learnerQuery->where('users_id', $user->id)
                        );
                    });
                }
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap steps retrieved successfully.',
            'data' => $query->latest()->paginate(15),
        ]);
    }

    /**
     * Create roadmap steps.
     * Only authorized staff can create them.
     */
    public function store(
        LearnerRoadmapStepRequest $request
    ): JsonResponse {
        $user = ApiAccess::user($request);

        if (!$user || !ApiAccess::isStaff($user)) {
            return ApiAccess::forbidden(
                'Only authorized staff can create roadmap steps.'
            );
        }

        if (ApiAccess::isTeacher($user) && !$this->isAdvisoryRoadmap((int) $request->validated('learner_roadmap_id'), $user)) {
            return ApiAccess::forbidden('You are not authorized to create roadmap steps for this learner.');
        }

        $step = LearnerRoadmapStep::create(
            $request->validated()
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step created successfully.',
            'data' => $step->load([
                'learnerRoadmap',
                'roadmapStep',
            ]),
        ], 201);
    }

    /**
     * Display a specific roadmap step.
     */
    public function show(
        Request $request,
        LearnerRoadmapStep $learnerRoadmapStep
    ): JsonResponse {
        $user = ApiAccess::user($request);

        if (!$user) {
            return ApiAccess::forbidden('Unauthenticated.');
        }

        if (ApiAccess::isTeacher($user) && !$this->isAdvisoryRoadmap((int) $learnerRoadmapStep->learner_roadmap_id, $user)) {
            return ApiAccess::forbidden('You are not authorized to view this roadmap step.');
        }

        if (
            !ApiAccess::isStaff($user)
            && !$this->canAccessStep($learnerRoadmapStep, $user)
        ) {
            return ApiAccess::forbidden(
                'You are not authorized to view this roadmap step.'
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step retrieved successfully.',
            'data' => $learnerRoadmapStep->load([
                'learnerRoadmap.routeEvaluation.recommendedRoute',
                'learnerRoadmap.roadmapTemplate',
                'roadmapStep',
            ]),
        ]);
    }

    /**
     * Update roadmap step progress.
     */
    public function update(
        LearnerRoadmapStepRequest $request,
        LearnerRoadmapStep $learnerRoadmapStep
    ): JsonResponse {
        $user = ApiAccess::user($request);

        if (!$user) {
            return ApiAccess::forbidden('Unauthenticated.');
        }

        $isStaff = ApiAccess::isStaff($user);

        if (ApiAccess::isTeacher($user) && !$this->isAdvisoryRoadmap((int) $learnerRoadmapStep->learner_roadmap_id, $user)) {
            return ApiAccess::forbidden('You are not authorized to update this roadmap step.');
        }

        if (
            !$isStaff
            && !$this->canAccessStep($learnerRoadmapStep, $user)
        ) {
            return ApiAccess::forbidden(
                'You are not authorized to update this roadmap step.'
            );
        }

        $validated = $request->validated();

        if (!$isStaff) {
            // Learners may only update their own progress.
            $validated = array_intersect_key(
                $validated,
                array_flip([
                    'status',
                    'completed_at',
                ])
            );
        }

        $learnerRoadmapStep->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step updated successfully.',
            'data' => $learnerRoadmapStep->fresh()->load([
                'learnerRoadmap.routeEvaluation.recommendedRoute',
                'learnerRoadmap.roadmapTemplate',
                'roadmapStep',
            ]),
        ]);
    }

    /**
     * Delete roadmap steps.
     * Only authorized staff can delete them.
     */
    public function destroy(
        Request $request,
        LearnerRoadmapStep $learnerRoadmapStep
    ): JsonResponse {
        $user = ApiAccess::user($request);

        if (!$user || !ApiAccess::isStaff($user)) {
            return ApiAccess::forbidden(
                'Only authorized staff can delete roadmap steps.'
            );
        }

        if (ApiAccess::isTeacher($user) && !$this->isAdvisoryRoadmap((int) $learnerRoadmapStep->learner_roadmap_id, $user)) {
            return ApiAccess::forbidden('You are not authorized to delete this roadmap step.');
        }

        $learnerRoadmapStep->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step deleted successfully.',
        ]);
    }
}
