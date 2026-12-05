<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Models\RecommendationRoute;
use App\Models\RouteAssessmentSession;
use App\Models\RouteAssessmentQuestion;
use App\Models\RouteAssessmentResponse;
use App\Services\RouteScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RouteAssessmentController extends Controller
{
    public function mySessions(Request $request)
    {
        $user = $request->user('api');
        $learner = \App\Models\Learner::where('users_id', $user?->id)->first();

        $sessions = $learner
            ? RouteAssessmentSession::with(['evaluation.recommendations.recommendationRoute'])
                ->where('learner_id', $learner->id)
                ->latest()
                ->get()
            : collect();

        return response()->json([
            'status' => 'success',
            'message' => 'Student assessment sessions retrieved successfully.',
            'data' => $sessions,
        ]);
    }

    public function indexSessions()
    {
        $sessions = RouteAssessmentSession::with([
            'learner.user.userDetails',
            'evaluation.recommendations.recommendationRoute',
        ])->latest()->paginate(15);

        return response()->json([
            'status' => 'success',
            'message' => 'Route assessment sessions retrieved successfully.',
            'data' => $sessions,
        ]);
    }

    public function questions()
    {
        $routes = RecommendationRoute::where('is_active', true)
            ->with([
                'questions' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('order_number')
                        ->with(['options' => function ($optionQuery) {
                            $optionQuery->orderBy('order_number');
                        }]);
                }
            ])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $routes,
        ]);
    }

    public function start(Request $request)
    {
        $user = $request->user();

        $learner = \App\Models\Learner::where('users_id', $user->id)
            ->first();

        if (!$learner) {
            return response()->json([
                'success' => false,
                'message' => 'No learner profile is associated with this account.',
            ], 404);
        }

        $session = RouteAssessmentSession::create([
            'learner_id' => $learner->id,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Route assessment started.',
            'data' => $session,
        ], 201);
    }

    public function saveResponses(Request $request, int $session)
    {
        $assessment = RouteAssessmentSession::findOrFail($session);

        $learnerId = \App\Models\Learner::where(
            'users_id',
            $request->user()->id
        )->value('id');

        if (!$learnerId || (string) $learnerId !== (string) $assessment->learner_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized assessment session.',
            ], 403);
        }

        if ($assessment->status !== 'in_progress') {
            return response()->json([
                'success' => false,
                'message' => 'This assessment session is not open for responses.',
            ], 422);
        }

        $validated = $request->validate([
            'responses' => ['required', 'array', 'min:1'],
            'responses.*.question_id' => [
                'required',
                'integer',
                'distinct',
                'exists:route_assessment_questions,id',
            ],
            'responses.*.option_id' => [
                'required',
                'integer',
                'exists:route_assessment_options,id',
            ],
        ]);

        DB::transaction(function () use ($validated, $assessment) {
            foreach ($validated['responses'] as $answer) {
                $question = RouteAssessmentQuestion::findOrFail(
                    $answer['question_id']
                );

                $option = DB::table('route_assessment_options')
                    ->where('id', $answer['option_id'])
                    ->where(
                        'route_assessment_question_id',
                        $question->id
                    )
                    ->first();

                if (!$option) {
                    abort(422, 'The selected option does not belong to the question.');
                }

                RouteAssessmentResponse::updateOrCreate(
                    [
                        'route_assessment_session_id' => $assessment->id,
                        'route_assessment_question_id' => $question->id,
                    ],
                    [
                        'route_assessment_option_id' => $option->id,
                    ]
                );
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Assessment responses saved.',
            'responses_saved' => count($validated['responses']),
        ]);
    }

    public function evaluate(
        int $session,
        RouteScoringService $scoringService
    ) {
        $assessment = RouteAssessmentSession::findOrFail($session);

        $learnerId = \App\Models\Learner::where(
            'users_id',
            request()->user()->id
        )->value('id');

        if (!$learnerId || (string) $learnerId !== (string) $assessment->learner_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized assessment session.',
            ], 403);
        }

        if ($assessment->status !== 'in_progress') {
            return response()->json([
                'success' => false,
                'message' => 'This assessment session cannot be submitted.',
            ], 422);
        }

        try {
            $result = $scoringService->evaluate($assessment->id);

            $assessment->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Assessment evaluated successfully.',
                'data' => $result,
            ]);
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    public function result(int $session)
    {
        $assessment = RouteAssessmentSession::with([
            'evaluation.dimensionScores',
            'evaluation.recommendations.recommendationRoute',
            'evaluation.recommendedRoute',
        ])->findOrFail($session);

        $learnerId = \App\Models\Learner::where(
            'users_id',
            request()->user()->id
        )->value('id');

        if (!$learnerId || (string) $learnerId !== (string) $assessment->learner_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized assessment session.',
            ], 403);
        }

        if (!$assessment->evaluation) {
            return response()->json([
                'success' => false,
                'message' => 'No evaluation result is available yet.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $assessment->evaluation,
        ]);
    }
}