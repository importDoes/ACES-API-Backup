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

        if (!$user) {
            return ApiAccess::forbidden('Unauthenticated.');
        }

        $query = LearnerReport::with([
            'evaluation',
            'generatedBy',
        ]);

        if (!ApiAccess::isStaff($user)) {
            $query->whereHas(
                'evaluation.assessmentSession.learner',
                fn ($learnerQuery) => $learnerQuery->where('users_id', $user->id)
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner reports retrieved successfully.',
            'data' => $query->latest()->paginate(15),
        ]);
    }

    public function store(LearnerReportRequest $request): JsonResponse
    {
        $user = ApiAccess::user($request);

        if (!$user || !ApiAccess::isStaff($user)) {
            return ApiAccess::forbidden('Only authorized staff can generate learner reports.');
        }

        // Report generation will be implemented through a dedicated service.
        return response()->json([
            'status' => 'error',
            'message' => 'Report generation service has not been implemented yet.',
        ], 501);
    }

    public function show(
        Request $request,
        LearnerReport $learnerReport
    ): JsonResponse {
        $user = ApiAccess::user($request);

        if (!$user) {
            return ApiAccess::forbidden('Unauthenticated.');
        }

        if (!ApiAccess::isStaff($user)) {
            $belongsToUser = $learnerReport->evaluation()
                ->whereHas(
                    'assessmentSession.learner',
                    fn ($query) => $query->where('users_id', $user->id)
                )
                ->exists();

            if (!$belongsToUser) {
                return ApiAccess::forbidden('You are not authorized to view this report.');
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learner report retrieved successfully.',
            'data' => $learnerReport->load([
                'evaluation',
                'generatedBy',
            ]),
        ]);
    }

    public function destroy(
        Request $request,
        LearnerReport $learnerReport
    ): JsonResponse {
        $user = ApiAccess::user($request);

        if (!$user || !ApiAccess::isStaff($user)) {
            return ApiAccess::forbidden('Only authorized staff can delete learner reports.');
        }

        $learnerReport->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Learner report deleted successfully.',
        ]);
    }
}
