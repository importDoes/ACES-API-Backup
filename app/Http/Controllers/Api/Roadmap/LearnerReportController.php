<?php

namespace App\Http\Controllers\Api\Roadmap;

use App\Http\Controllers\Controller;
use App\Http\Requests\LearnerReportRequest;
use App\Models\LearnerReport;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LearnerReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);
        $query = LearnerReport::with('evaluation');

        if (!ApiAccess::isStaff($user)) {
            $query->whereHas('evaluation.assessmentSession.learner', function ($q) use ($user) {
                $q->where('users_id', $user?->id);
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner reports retrieved successfully.',
            'data' => $query->paginate(15),
        ]);
    }

    public function store(LearnerReportRequest $request): JsonResponse
    {
        $user = ApiAccess::user($request);
        if (!ApiAccess::isStaff($user)) {
            return ApiAccess::forbidden();
        }

        // Report generation should be handled by a dedicated service.
        // This endpoint should eventually call that service.

        return response()->json([
            'status' => 'error',
            'message' => 'Report generation service has not been implemented yet.',
        ], 501);
    }

    public function show(Request $request, LearnerReport $learnerReport): JsonResponse
    {
        $user = ApiAccess::user($request);
        $ownerId = $learnerReport->evaluation?->assessmentSession?->learner?->users_id;
        if (!ApiAccess::isStaff($user) && $ownerId !== $user?->id) {
            return ApiAccess::forbidden();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner report retrieved successfully.',
            'data' => $learnerReport->load('evaluation'),
        ]);
    }

    public function destroy(Request $request, LearnerReport $learnerReport): JsonResponse
    {
        $user = ApiAccess::user($request);
        $ownerId = $learnerReport->evaluation?->assessmentSession?->learner?->users_id;
        if (!ApiAccess::isStaff($user) && $ownerId !== $user?->id) {
            return ApiAccess::forbidden();
        }

        $learnerReport->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Learner report deleted successfully.',
        ]);
    }
}
