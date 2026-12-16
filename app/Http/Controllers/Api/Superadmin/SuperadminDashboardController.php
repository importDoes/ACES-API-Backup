<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentSession;
use App\Models\GuidanceReview;
use App\Models\LearnerReport;
use App\Models\LearnerRoadmap;
use App\Models\Role;
use App\Models\RouteAssessmentSession;
use App\Models\RouteEvaluation;
use App\Models\RouteEvaluationAIContent;
use App\Models\RouteRecommendation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SuperadminDashboardController extends Controller
{
    public function overview(): JsonResponse
    {
        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $inactiveUsers = User::where('is_active', false)->count();

        $roleCounts = Role::query()
            ->leftJoin('user_details', 'roles.id', '=', 'user_details.role_id')
            ->select('roles.slug', 'roles.name', DB::raw('COUNT(user_details.id) as total'))
            ->groupBy('roles.id', 'roles.slug', 'roles.name')
            ->orderBy('roles.id')
            ->get()
            ->map(fn ($row) => [
                'slug' => $row->slug,
                'name' => $row->name,
                'total' => (int) $row->total,
            ]);

        $routeSessionsTotal = RouteAssessmentSession::count();
        $routeSessionsCompleted = RouteAssessmentSession::whereHas('evaluation')->count();
        $routeSessionsInProgress = max(0, $routeSessionsTotal - $routeSessionsCompleted);
        $completionRate = $routeSessionsTotal > 0
            ? round(($routeSessionsCompleted / $routeSessionsTotal) * 100, 1)
            : 0.0;

        $aiTotal = RouteEvaluationAIContent::count();
        $aiCompleted = RouteEvaluationAIContent::where('generation_status', 'completed')->count();
        $aiFailed = RouteEvaluationAIContent::where('generation_status', 'failed')->count();
        $aiPending = max(0, $aiTotal - $aiCompleted - $aiFailed);

        $aiByProvider = RouteEvaluationAIContent::query()
            ->select('provider', 'model', 'generation_status', DB::raw('COUNT(*) as total'))
            ->groupBy('provider', 'model', 'generation_status')
            ->get();

        $topRoutes = RouteRecommendation::query()
            ->join('recommendation_routes', 'route_recommendations.recommendation_route_id', '=', 'recommendation_routes.id')
            ->select('recommendation_routes.id', 'recommendation_routes.name', DB::raw('COUNT(route_recommendations.id) as total'))
            ->groupBy('recommendation_routes.id', 'recommendation_routes.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $recentSessions = RouteAssessmentSession::with([
            'learner.user.userDetails',
            'evaluation.recommendations.recommendationRoute',
        ])
            ->latest('id')
            ->limit(10)
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Superadmin overview retrieved successfully.',
            'data' => [
                'users' => [
                    'total' => $totalUsers,
                    'active' => $activeUsers,
                    'inactive' => $inactiveUsers,
                    'by_role' => $roleCounts,
                ],
                'assessments' => [
                    'route_sessions_total' => $routeSessionsTotal,
                    'route_sessions_completed' => $routeSessionsCompleted,
                    'route_sessions_in_progress' => $routeSessionsInProgress,
                    'completion_rate' => $completionRate,
                    'legacy_sessions_total' => AssessmentSession::count(),
                    'evaluations_total' => RouteEvaluation::count(),
                    'recommendations_total' => RouteRecommendation::count(),
                    'learner_roadmaps_total' => LearnerRoadmap::count(),
                    'learner_reports_total' => LearnerReport::count(),
                    'guidance_reviews_total' => GuidanceReview::count(),
                ],
                'ai' => [
                    'total' => $aiTotal,
                    'completed' => $aiCompleted,
                    'failed' => $aiFailed,
                    'pending' => $aiPending,
                    'by_provider' => $aiByProvider,
                ],
                'top_routes' => $topRoutes,
                'recent_sessions' => $recentSessions,
            ],
        ]);
    }

    public function systemHealth(): JsonResponse
    {
        $dbStatus = 'ok';
        $migrationsCount = 0;

        try {
            DB::select('SELECT 1');
            $migrationsCount = DB::table('migrations')->count();
        } catch (\Throwable) {
            $dbStatus = 'error';
        }

        $activeProvider = config('services.ai_provider', 'openai');

        return response()->json([
            'status' => 'success',
            'message' => 'System health retrieved successfully.',
            'data' => [
                'app' => [
                    'environment' => app()->environment(),
                    'debug' => (bool) config('app.debug'),
                    'php_version' => PHP_VERSION,
                    'laravel_version' => app()->version(),
                ],
                'database' => [
                    'connection' => config('database.default'),
                    'status' => $dbStatus,
                    'migrations_ran' => $migrationsCount,
                ],
                'cache_driver' => config('cache.default'),
                'queue_connection' => config('queue.default'),
                'ai' => [
                    'active_provider' => $activeProvider,
                    'openai' => [
                        'key_configured' => ! empty(config('services.openai.key')),
                        'model' => config('services.openai.model'),
                        'base_url' => config('services.openai.base_url'),
                        'timeout' => config('services.openai.timeout'),
                    ],
                    'groq' => [
                        'key_configured' => ! empty(config('services.groq.key')),
                        'model' => config('services.groq.model'),
                        'base_url' => config('services.groq.base_url'),
                        'timeout' => config('services.groq.timeout'),
                    ],
                ],
                'recent_activity' => [
                    'latest_session_at' => RouteAssessmentSession::latest('id')->value('created_at'),
                    'latest_evaluation_at' => RouteEvaluation::latest('id')->value('evaluated_at')
                        ?? RouteEvaluation::latest('id')->value('created_at'),
                    'latest_ai_generated_at' => RouteEvaluationAIContent::latest('id')->value('generated_at')
                        ?? RouteEvaluationAIContent::latest('id')->value('created_at'),
                ],
            ],
        ]);
    }
}
