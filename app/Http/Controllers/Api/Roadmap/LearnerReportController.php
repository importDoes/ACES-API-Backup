<?php

namespace App\Http\Controllers\Api\Roadmap;

use App\Http\Controllers\Controller;
use App\Http\Requests\LearnerReportRequest;
use App\Models\LearnerReport;
use Illuminate\Http\JsonResponse;

class LearnerReportController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Learner reports retrieved successfully.',
            'data' => LearnerReport::with('evaluation')->paginate(15),
        ]);
    }

    public function store(LearnerReportRequest $request): JsonResponse
    {
        // Report generation should be handled by a dedicated service.
        // This endpoint should eventually call that service.

        return response()->json([
            'status' => 'error',
            'message' => 'Report generation service has not been implemented yet.',
        ], 501);
    }

    public function show(LearnerReport $learnerReport): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Learner report retrieved successfully.',
            'data' => $learnerReport->load('evaluation'),
        ]);
    }

    public function destroy(LearnerReport $learnerReport): JsonResponse
    {
        $learnerReport->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Learner report deleted successfully.',
        ]);
    }
}
