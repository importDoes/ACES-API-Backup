<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\GuidanceReview;
use App\Models\LearnerReport;
use App\Models\RouteEvaluation;
use App\Models\RouteEvaluationAIContent;
use App\Services\AI\AIRecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class OversightController extends Controller
{
    public function evaluations(Request $request): JsonResponse
    {
        $query = RouteEvaluation::with([
            'session.learner.user.userDetails',
            'recommendedRoute',
            'aiContent',
            'recommendations.recommendationRoute',
        ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('riasec_profile', 'like', "%{$search}%")
                    ->orWhere('selected_onet_soc_code', 'like', "%{$search}%")
                    ->orWhereHas('session.learner', function ($l) use ($search) {
                        $l->where('lrn', 'like', "%{$search}%")
                            ->orWhereHas('user.userDetails', function ($d) use ($search) {
                                $d->where('name', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if ($status = trim((string) $request->query('status', ''))) {
            $query->where('evaluation_status', $status);
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json([
            'status' => 'success',
            'message' => 'Route evaluations retrieved successfully.',
            'data' => $query->latest('id')->paginate($perPage),
        ]);
    }

    public function guidanceReviews(Request $request): JsonResponse
    {
        $query = GuidanceReview::with([
            'evaluation.learner.user.userDetails',
            'guidancePersonnel.user.userDetails',
        ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('comments', 'like', "%{$search}%")
                    ->orWhereHas('guidancePersonnel.user.userDetails', function ($d) use ($search) {
                        $d->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('evaluation.learner.user.userDetails', function ($d) use ($search) {
                        $d->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = trim((string) $request->query('status', ''))) {
            $query->where('review_status', $status);
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json([
            'status' => 'success',
            'message' => 'Guidance reviews retrieved successfully.',
            'data' => $query->latest('id')->paginate($perPage),
        ]);
    }

    public function learnerReports(Request $request): JsonResponse
    {
        $query = LearnerReport::with([
            'evaluation.learner.user.userDetails',
            'generatedBy.userDetails',
        ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('file_path', 'like', "%{$search}%")
                    ->orWhereHas('evaluation.learner.user.userDetails', function ($d) use ($search) {
                        $d->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json([
            'status' => 'success',
            'message' => 'Learner reports retrieved successfully.',
            'data' => $query->latest('id')->paginate($perPage),
        ]);
    }

    public function aiContents(Request $request): JsonResponse
    {
        $query = RouteEvaluationAIContent::with([
            'evaluation.session.learner.user.userDetails',
            'evaluation.recommendedRoute',
        ]);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('provider', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhereHas('evaluation.session.learner', function ($l) use ($search) {
                        $l->where('lrn', 'like', "%{$search}%")
                            ->orWhereHas('user.userDetails', function ($d) use ($search) {
                                $d->where('name', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if ($status = trim((string) $request->query('status', ''))) {
            $query->where('generation_status', $status);
        }

        if ($provider = trim((string) $request->query('provider', ''))) {
            $query->where('provider', $provider);
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json([
            'status' => 'success',
            'message' => 'AI evaluation contents retrieved successfully.',
            'data' => $query->latest('id')->paginate($perPage),
        ]);
    }

    public function retryAiContent(
        RouteEvaluationAIContent $aiContent,
        AIRecommendationService $aiService
    ): JsonResponse {
        $activeProvider = (string) config('services.ai_provider', 'openai');
        $providerKey = config("services.{$activeProvider}.key");

        if (empty($providerKey)) {
            return response()->json([
                'status' => 'error',
                'message' => "AI provider '{$activeProvider}' API key is not configured.",
            ], 422);
        }

        $evaluation = $aiContent->evaluation;
        if (! $evaluation) {
            return response()->json([
                'status' => 'error',
                'message' => 'Associated route evaluation record was not found.',
            ], 422);
        }

        try {
            $generated = $aiService->generate($evaluation);

            $aiContent->update([
                'provider' => $generated['provider'] ?? $activeProvider,
                'model' => $generated['model'] ?? (string) config("services.{$activeProvider}.model"),
                'generation_status' => 'completed',
                'explanation' => $generated['explanation'] ?? $aiContent->explanation,
                'roadmap_suggestions' => $generated['roadmap_suggestions'] ?? $aiContent->roadmap_suggestions,
                'generated_at' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'AI content regenerated successfully.',
                'data' => $aiContent->fresh()->load([
                    'evaluation.session.learner.user.userDetails',
                    'evaluation.recommendedRoute',
                ]),
            ]);
        } catch (RuntimeException $e) {
            $aiContent->update(['generation_status' => 'failed']);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable) {
            $aiContent->update(['generation_status' => 'failed']);

            return response()->json([
                'status' => 'error',
                'message' => 'AI provider request failed. Please verify provider connectivity and try again.',
            ], 503);
        }
    }
}
