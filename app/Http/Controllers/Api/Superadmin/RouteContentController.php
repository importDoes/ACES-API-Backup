<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\RecommendationRoute;
use App\Models\RoadmapTemplate;
use App\Models\RouteAssessmentOption;
use App\Models\RouteAssessmentQuestion;
use App\Models\RouteEvaluation;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RouteContentController extends Controller
{
    public function routesIndex(Request $request): JsonResponse
    {
        $query = RecommendationRoute::withCount(['questions', 'recommendations']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Recommendation routes retrieved successfully.',
            'data' => $query->orderBy('id')->get(),
        ]);
    }

    public function routeStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('recommendation_routes', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $route = RecommendationRoute::create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Recommendation route created successfully.',
            'data' => $route->loadCount(['questions', 'recommendations']),
        ], 201);
    }

    public function routeUpdate(Request $request, RecommendationRoute $recommendationRoute): JsonResponse
    {
        $validated = $request->validate([
            'code' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('recommendation_routes', 'code')->ignore($recommendationRoute->id),
            ],
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $recommendationRoute->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Recommendation route updated successfully.',
            'data' => $recommendationRoute->fresh()->loadCount(['questions', 'recommendations']),
        ]);
    }

    public function routeDestroy(RecommendationRoute $recommendationRoute): JsonResponse
    {
        $hasDependencies = $recommendationRoute->questions()->exists()
            || $recommendationRoute->recommendations()->exists()
            || $recommendationRoute->dimensionScores()->exists()
            || RouteEvaluation::where('recommended_route_id', $recommendationRoute->id)->exists()
            || RoadmapTemplate::where('recommendation_route_id', $recommendationRoute->id)->exists();

        if ($hasDependencies) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete this recommendation route because it is referenced by questions, evaluations, recommendations, or roadmap templates.',
            ], 422);
        }

        try {
            $recommendationRoute->delete();
        } catch (QueryException) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete this recommendation route because it is referenced by existing records.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Recommendation route deleted successfully.',
        ]);
    }

    public function questionsIndex(Request $request): JsonResponse
    {
        $query = RouteAssessmentQuestion::with(['recommendationRoute', 'options']);

        if ($routeId = $request->query('recommendation_route_id')) {
            $query->where('recommendation_route_id', $routeId);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('question_text', 'like', "%{$search}%")
                    ->orWhere('dimension_code', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Route assessment questions retrieved successfully.',
            'data' => $query->orderBy('recommendation_route_id')->orderBy('order_number')->get(),
        ]);
    }

    public function questionStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recommendation_route_id' => ['required', 'integer', 'exists:recommendation_routes,id'],
            'dimension_code' => ['required', 'string', 'max:50'],
            'question_text' => ['required', 'string'],
            'response_type' => ['sometimes', 'string', 'max:50'],
            'is_required' => ['sometimes', 'boolean'],
            'order_number' => ['sometimes', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
            'options' => ['sometimes', 'array'],
            'options.*.option_label' => ['required_with:options', 'string', 'max:255'],
            'options.*.score_value' => ['required_with:options', 'integer'],
            'options.*.order_number' => ['sometimes', 'integer', 'min:1'],
        ]);

        $question = DB::transaction(function () use ($validated) {
            $question = RouteAssessmentQuestion::create([
                'recommendation_route_id' => $validated['recommendation_route_id'],
                'dimension_code' => $validated['dimension_code'],
                'question_text' => $validated['question_text'],
                'response_type' => $validated['response_type'] ?? 'likert',
                'is_required' => $validated['is_required'] ?? true,
                'order_number' => $validated['order_number'] ?? 1,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            if (! empty($validated['options'])) {
                foreach ($validated['options'] as $idx => $opt) {
                    $question->options()->create([
                        'option_label' => $opt['option_label'],
                        'score_value' => $opt['score_value'],
                        'order_number' => $opt['order_number'] ?? ($idx + 1),
                    ]);
                }
            }

            return $question;
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Route assessment question created successfully.',
            'data' => $question->load(['recommendationRoute', 'options']),
        ], 201);
    }

    public function questionUpdate(Request $request, RouteAssessmentQuestion $routeAssessmentQuestion): JsonResponse
    {
        $validated = $request->validate([
            'recommendation_route_id' => ['sometimes', 'integer', 'exists:recommendation_routes,id'],
            'dimension_code' => ['sometimes', 'string', 'max:50'],
            'question_text' => ['sometimes', 'string'],
            'response_type' => ['sometimes', 'string', 'max:50'],
            'is_required' => ['sometimes', 'boolean'],
            'order_number' => ['sometimes', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $routeAssessmentQuestion->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Route assessment question updated successfully.',
            'data' => $routeAssessmentQuestion->fresh()->load(['recommendationRoute', 'options']),
        ]);
    }

    public function questionDestroy(RouteAssessmentQuestion $routeAssessmentQuestion): JsonResponse
    {
        if ($routeAssessmentQuestion->responses()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete this question because learner assessment responses already reference it.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($routeAssessmentQuestion) {
                $routeAssessmentQuestion->options()->delete();
                $routeAssessmentQuestion->delete();
            });
        } catch (QueryException) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete this question because it is referenced by existing assessment records.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Route assessment question deleted successfully.',
        ]);
    }

    public function optionStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'route_assessment_question_id' => ['required', 'integer', 'exists:route_assessment_questions,id'],
            'option_label' => ['required', 'string', 'max:255'],
            'score_value' => ['required', 'integer'],
            'order_number' => ['sometimes', 'integer', 'min:1'],
        ]);

        $option = RouteAssessmentOption::create([
            'route_assessment_question_id' => $validated['route_assessment_question_id'],
            'option_label' => $validated['option_label'],
            'score_value' => $validated['score_value'],
            'order_number' => $validated['order_number'] ?? 1,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Question option created successfully.',
            'data' => $option,
        ], 201);
    }

    public function optionUpdate(Request $request, RouteAssessmentOption $routeAssessmentOption): JsonResponse
    {
        $validated = $request->validate([
            'option_label' => ['sometimes', 'string', 'max:255'],
            'score_value' => ['sometimes', 'integer'],
            'order_number' => ['sometimes', 'integer', 'min:1'],
        ]);

        $routeAssessmentOption->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Question option updated successfully.',
            'data' => $routeAssessmentOption->fresh(),
        ]);
    }

    public function optionDestroy(RouteAssessmentOption $routeAssessmentOption): JsonResponse
    {
        if ($routeAssessmentOption->responses()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete this option because learner assessment responses already reference it.',
            ], 422);
        }

        try {
            $routeAssessmentOption->delete();
        } catch (QueryException) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete this option because it is referenced by existing records.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Question option deleted successfully.',
        ]);
    }
}
