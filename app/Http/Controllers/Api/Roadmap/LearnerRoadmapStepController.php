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
    public function index(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);
        $query = LearnerRoadmapStep::with([
            'learnerRoadmap',
            'roadmapStep',
        ]);

        if (!ApiAccess::isStaff($user)) {
            $query->whereHas('learnerRoadmap.evaluation.assessmentSession.learner', function ($q) use ($user) {
                $q->where('users_id', $user?->id);
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap steps retrieved successfully.',
            'data' => $query->paginate(15),
        ]);
    }

    public function store(LearnerRoadmapStepRequest $request): JsonResponse
    {
        $user = ApiAccess::user($request);
        $validated = $request->validated();

        if (!ApiAccess::isStaff($user)) {
            $roadmap = LearnerRoadmap::with('evaluation.assessmentSession.learner')->find($validated['learner_roadmap_id'] ?? null);
            if (!$roadmap || $roadmap->evaluation?->assessmentSession?->learner?->users_id !== $user?->id) {
                return ApiAccess::forbidden();
            }
        }

        $step = LearnerRoadmapStep::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step created successfully.',
            'data' => $step,
        ], 201);
    }

    public function show(Request $request, LearnerRoadmapStep $learnerRoadmapStep): JsonResponse
    {
        $user = ApiAccess::user($request);
        $ownerId = $learnerRoadmapStep->learnerRoadmap?->evaluation?->assessmentSession?->learner?->users_id;
        if (!ApiAccess::isStaff($user) && $ownerId !== $user?->id) {
            return ApiAccess::forbidden();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step retrieved successfully.',
            'data' => $learnerRoadmapStep->load([
                'learnerRoadmap',
                'roadmapStep',
            ]),
        ]);
    }

    public function update(
        LearnerRoadmapStepRequest $request,
        LearnerRoadmapStep $learnerRoadmapStep
    ): JsonResponse {
        $user = ApiAccess::user($request);
        $ownerId = $learnerRoadmapStep->learnerRoadmap?->evaluation?->assessmentSession?->learner?->users_id;
        if (!ApiAccess::isStaff($user) && $ownerId !== $user?->id) {
            return ApiAccess::forbidden();
        }

        $validated = $request->validated();
        if (!ApiAccess::isStaff($user) && isset($validated['learner_roadmap_id'])) {
            $roadmap = LearnerRoadmap::with('evaluation.assessmentSession.learner')->find($validated['learner_roadmap_id']);
            if (!$roadmap || $roadmap->evaluation?->assessmentSession?->learner?->users_id !== $user?->id) {
                return ApiAccess::forbidden();
            }
        }

        $learnerRoadmapStep->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step updated successfully.',
            'data' => $learnerRoadmapStep->fresh(),
        ]);
    }

    public function destroy(Request $request, LearnerRoadmapStep $learnerRoadmapStep): JsonResponse
    {
        $user = ApiAccess::user($request);
        $ownerId = $learnerRoadmapStep->learnerRoadmap?->evaluation?->assessmentSession?->learner?->users_id;
        if (!ApiAccess::isStaff($user) && $ownerId !== $user?->id) {
            return ApiAccess::forbidden();
        }

        $learnerRoadmapStep->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap step deleted successfully.',
        ]);
    }
}
