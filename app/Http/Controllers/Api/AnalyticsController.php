<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Learner;
use App\Models\RouteAssessmentSession;
use App\Models\RouteEvaluation;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);

        if (! ApiAccess::isStaff($user)) {
            return ApiAccess::forbidden('Unauthorized.');
        }

        $isTeacher = ApiAccess::isTeacher($user);
        $advisoryLearnerIds = $isTeacher ? ApiAccess::advisoryLearnerIds($user) : null;

        if ($isTeacher && empty($advisoryLearnerIds)) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'total_students' => 0,
                    'completed_assessments' => 0,
                    'in_progress_assessments' => 0,
                    'completion_rate' => 0.0,
                    'riasec_distribution' => [],
                ],
            ]);
        }

        $totalStudents = Learner::query()
            ->when($isTeacher, fn ($q) => $q->whereIn('id', $advisoryLearnerIds))
            ->count();

        $completedAssessments = RouteAssessmentSession::query()
            ->where('status', 'completed')
            ->when($isTeacher, fn ($q) => $q->whereIn('learner_id', $advisoryLearnerIds))
            ->count();

        $inProgressAssessments = RouteAssessmentSession::query()
            ->where('status', 'in_progress')
            ->when($isTeacher, fn ($q) => $q->whereIn('learner_id', $advisoryLearnerIds))
            ->count();

        $totalSessions = $completedAssessments + $inProgressAssessments;
        $completionRate = $totalSessions > 0
            ? round(($completedAssessments / $totalSessions) * 100, 2)
            : 0.0;

        $riasecDistribution = RouteEvaluation::query()
            ->select('riasec_profile', DB::raw('COUNT(*) as count'))
            ->whereNotNull('riasec_profile')
            ->when($isTeacher, function ($q) use ($advisoryLearnerIds) {
                $q->whereHas('session', fn ($sq) => $sq->whereIn('learner_id', $advisoryLearnerIds));
            })
            ->groupBy('riasec_profile')
            ->orderByDesc('count')
            ->get()
            ->map(fn ($row) => [
                'riasec_profile' => $row->riasec_profile,
                'count' => (int) $row->count,
            ])
            ->values()
            ->all();

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_students' => $totalStudents,
                'completed_assessments' => $completedAssessments,
                'in_progress_assessments' => $inProgressAssessments,
                'completion_rate' => $completionRate,
                'riasec_distribution' => $riasecDistribution,
            ],
        ]);
    }
}
