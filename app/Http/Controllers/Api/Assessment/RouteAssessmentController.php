<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Learner;
use App\Models\RecommendationRoute;
use App\Models\RouteAssessmentSession;
use App\Models\RouteAssessmentQuestion;
use App\Models\RouteAssessmentResponse;
use App\Models\RouteEvaluationAIContent;
use App\Services\OccupationMatchingService;
use App\Services\RouteScoringService;
use App\Services\RouteRoadmapGenerationService;
use App\Services\AI\AIRecommendationService;
use App\Support\ApiAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RouteAssessmentController extends Controller
{
    /**
     * Retrieve active route assessment questions.
     */
    public function questions()
    {
        $routes = RecommendationRoute::where('is_active', true)
            ->with([
                'questions' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('order_number')
                        ->with([
                            'options' => function ($optionQuery) {
                                $optionQuery->orderBy('order_number');
                            }
                        ]);
                }
            ])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $routes,
        ]);
    }

    /**
     * Retrieve the authenticated learner's assessment history.
     */
    public function mySessions(Request $request)
    {
        $user = ApiAccess::user($request);

        $learner = Learner::where('users_id', $user?->id)->first();

        $sessions = $learner
            ? RouteAssessmentSession::with([
                'evaluation.recommendations.recommendationRoute',
                'evaluation.recommendedRoute',
                'evaluation.learnerRoadmap.steps',
                'evaluation.aiContent',
            ])
                ->where('learner_id', $learner->id)
                ->latest()
                ->get()
            : collect();

        return response()->json([
            'success' => true,
            'message' => 'Student assessment sessions retrieved successfully.',
            'data' => $sessions,
        ]);
    }

    /**
     * Retrieve all assessment sessions for authorized staff.
     */
    public function indexSessions(Request $request)
    {
        $user = ApiAccess::user($request);

        if (!ApiAccess::isStaff($user)) {
            return ApiAccess::forbidden(
                'Only authorized staff can view all assessment sessions.'
            );
        }

        $sessions = RouteAssessmentSession::with([
            'learner.user.userDetails',
            'evaluation.recommendations.recommendationRoute',
            'evaluation.recommendedRoute',
            'evaluation.learnerRoadmap.steps',
            'evaluation.aiContent',
        ])
            ->when(ApiAccess::isTeacher($user), function ($query) use ($user) {
                $learnerIds = ApiAccess::advisoryLearnerIds($user);
                if (empty($learnerIds)) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('learner_id', $learnerIds);
                }
            })
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Route assessment sessions retrieved successfully.',
            'data' => $sessions,
        ]);
    }

    /**
     * Start a new route assessment session.
     */
    public function start(Request $request)
    {
        $user = $request->user();

        $learner = Learner::where('users_id', $user->id)->first();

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

    /**
     * Save learner assessment responses.
     */
    public function saveResponses(Request $request, int $session)
    {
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

        try {
            DB::transaction(function () use ($validated, $session, $request) {

                // Lock the session to prevent concurrent modifications.
                $assessment = RouteAssessmentSession::whereKey($session)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Verify session ownership.
                $learnerId = Learner::where(
                    'users_id',
                    $request->user()->id
                )->value('id');

                if (
                    !$learnerId ||
                    (string) $learnerId !== (string) $assessment->learner_id
                ) {
                    abort(403, 'Unauthorized assessment session.');
                }

                // Verify that the session is still open.
                if ($assessment->status !== 'in_progress') {
                    abort(422, 'This assessment session is not open for responses.');
                }

                foreach ($validated['responses'] as $answer) {

                    $question = RouteAssessmentQuestion::with('recommendationRoute')
                        ->findOrFail($answer['question_id']);

                    // Only active questions under active routes can be answered.
                    if (
                        !$question->is_active ||
                        !$question->recommendationRoute ||
                        !$question->recommendationRoute->is_active
                    ) {
                        abort(422, 'The selected question is not available.');
                    }

                    // Ensure the selected option belongs to the question.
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

        } catch (HttpExceptionInterface $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $exception->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => 'Assessment responses saved.',
            'responses_saved' => count($validated['responses']),
        ]);
    }

    /**
     * Evaluate the learner's responses and generate a roadmap.
     */
    public function evaluate(
        Request $request,
        int $session,
        RouteScoringService $scoringService,
        RouteRoadmapGenerationService $roadmapService,
        AIRecommendationService $aiService
    ) {
        try {
            // STEP 1: Perform deterministic scoring and complete the session.
            $result = DB::transaction(function () use (
                $request,
                $session,
                $scoringService
            ) {
                // Lock the session to prevent simultaneous submissions.
                $assessment = RouteAssessmentSession::whereKey($session)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Verify session ownership.
                $learnerId = Learner::where(
                    'users_id',
                    $request->user()->id
                )->value('id');

                if (
                    !$learnerId ||
                    (string) $learnerId !== (string) $assessment->learner_id
                ) {
                    abort(403, 'Unauthorized assessment session.');
                }

                // Recheck status while holding the lock.
                if ($assessment->status !== 'in_progress') {
                    abort(422, 'This assessment session cannot be submitted.');
                }

                // Generate the deterministic evaluation.
                $evaluation = $scoringService->evaluate($assessment->id);

                // Complete the session within the same transaction.
                $assessment->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

                return $evaluation;
            });

            // STEP 2: Generate the roadmap AFTER the scoring transaction commits.
            // A roadmap-generation failure must not invalidate the evaluation.
            try {
                $roadmapService->generate($result);

            } catch (\Throwable $exception) {
                Log::error('Route roadmap generation failed.', [
                    'route_evaluation_id' => $result->id,
                    'session_id' => $session,
                    'exception' => $exception->getMessage(),
                ]);
            }

            $matchedOccupations = $result->riasec_profile
                ? app(OccupationMatchingService::class)->match($result)->all()
                : null;

            // STEP 3: Generate AI-supported recommendation content.
            // AI must never modify deterministic scores or block the result.
            $shouldGenerateRiasecAi = (bool) (
                $result->riasec_profile &&
                $result->evaluation_status === 'completed'
            );
            $shouldGenerateLegacyAi = (bool) (
                !$result->riasec_profile &&
                $result->evaluation_status === 'recommended' &&
                $result->recommended_route_id
            );

            if ($shouldGenerateRiasecAi || $shouldGenerateLegacyAi) {
                try {
                    $result->loadMissing(['aiContent']);

                    $alreadyCompleted = $result->aiContent &&
                        $result->aiContent->generation_status === 'completed';

                    if (!$alreadyCompleted) {
                        if ($shouldGenerateRiasecAi) {
                            $result->loadMissing(['dimensionScores']);
                            $aiContent = $aiService->generate($result, $matchedOccupations);

                            RouteEvaluationAIContent::updateOrCreate(
                                ['route_evaluation_id' => $result->id],
                                [
                                    'provider' => $aiContent['provider'],
                                    'model' => $aiContent['model'],
                                    'generation_status' => 'completed',
                                    'explanation' => $aiContent['explanation'],
                                    'roadmap_suggestions' => $aiContent['occupation_explanations'] ?? [],
                                    'generated_at' => now(),
                                ]
                            );
                        } else {
                            // Refresh the evaluation to include the generated roadmap.
                            $result->load([
                                'recommendedRoute',
                                'dimensionScores.recommendationRoute',
                                'session.responses.question',
                                'session.responses.option',
                                'learnerRoadmap.steps',
                                'learnerRoadmap.roadmapTemplate',
                            ]);

                            if ($result->learnerRoadmap) {
                                $aiContent = $aiService->generate($result);

                                RouteEvaluationAIContent::updateOrCreate(
                                    ['route_evaluation_id' => $result->id],
                                    [
                                        'provider' => $aiContent['provider'],
                                        'model' => $aiContent['model'],
                                        'generation_status' => 'completed',
                                        'explanation' => $aiContent['explanation'],
                                        'roadmap_suggestions' => $aiContent['roadmap_suggestions'],
                                        'generated_at' => now(),
                                    ]
                                );
                            }
                        }
                    }
                } catch (\Throwable $exception) {
                    Log::warning('AI recommendation generation failed.', [
                        'route_evaluation_id' => $result->id,
                        'session_id' => $session,
                        'exception' => $exception->getMessage(),
                    ]);

                    // Record the failure without replacing deterministic results.
                    try {
                        RouteEvaluationAIContent::updateOrCreate(
                            [
                                'route_evaluation_id' => $result->id,
                            ],
                            [
                                'provider' => config('services.ai_provider', 'openai'),
                                'model' => config(
                                    'services.' . config('services.ai_provider', 'openai') . '.model'
                                ),
                                'generation_status' => 'failed',
                                'explanation' => null,
                                'roadmap_suggestions' => null,
                                'generated_at' => null,
                            ]
                        );
                    } catch (\Throwable $storageException) {
                        Log::error('AI generation failure could not be recorded.', [
                            'route_evaluation_id' => $result->id,
                            'exception' => $storageException->getMessage(),
                        ]);
                    }
                }
            }

            // STEP 4: Load the complete evaluation, roadmap, and AI content.
            $result->load([
                'session',
                'recommendedRoute',
                'dimensionScores',
                'recommendations.recommendationRoute',
                'learnerRoadmap.steps',
                'learnerRoadmap.roadmapTemplate.recommendationRoute',
                'aiContent',
            ]);

            if ($result->riasec_profile) {
                $result->setAttribute('matched_occupations', $matchedOccupations);
                if ($result->aiContent) {
                    $result->aiContent->setAttribute(
                        'occupation_explanations',
                        $result->aiContent->roadmap_suggestions ?? []
                    );
                }
            }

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

        } catch (HttpExceptionInterface $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $exception->getStatusCode());

        } catch (\RuntimeException $exception) {
            Log::error('Route assessment scoring configuration error.', [
                'session_id' => $session,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'The assessment could not be evaluated due to a system configuration issue. Please contact the guidance personnel.',
            ], 500);
        }
    }

    /**
     * Retrieve the result of the authenticated learner's session.
     */
    public function result(int $session)
    {
        $assessment = RouteAssessmentSession::with([
            'evaluation.dimensionScores.recommendationRoute',
            'evaluation.recommendations.recommendationRoute',
            'evaluation.recommendedRoute',
            'evaluation.learnerRoadmap.steps',
            'evaluation.learnerRoadmap.roadmapTemplate.recommendationRoute',
            'evaluation.aiContent',
        ])->findOrFail($session);

        $learnerId = Learner::where(
            'users_id',
            request()->user()->id
        )->value('id');

        $authUser = ApiAccess::user(request());
        $isAuthorizedTeacher = ApiAccess::isTeacher($authUser) &&
            in_array((int) $assessment->learner_id, array_map('intval', ApiAccess::advisoryLearnerIds($authUser)), true);
        $isAdminOrSuperadmin = ApiAccess::isStaff($authUser) && ! ApiAccess::isTeacher($authUser);

        if (
            !$isAuthorizedTeacher &&
            !$isAdminOrSuperadmin &&
            (!$learnerId || (string) $learnerId !== (string) $assessment->learner_id)
        ) {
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

        if ($assessment->evaluation->riasec_profile) {
            $assessment->evaluation->setAttribute(
                'matched_occupations',
                app(OccupationMatchingService::class)->match($assessment->evaluation)->all()
            );
            if ($assessment->evaluation->aiContent) {
                $assessment->evaluation->aiContent->setAttribute(
                    'occupation_explanations',
                    $assessment->evaluation->aiContent->roadmap_suggestions ?? []
                );
            }
        }

        return response()->json([
            'success' => true,
            'data' => $assessment->evaluation,
        ]);
    }

    /**
     * Select one of the student's Top 5 matched occupations and generate their RIASEC roadmap.
     */
    public function selectOccupation(
        Request $request,
        int $session,
        RouteRoadmapGenerationService $roadmapService
    ) {
        $validated = $request->validate([
            'onet_soc_code' => ['required', 'string', 'max:20'],
        ]);

        $assessment = RouteAssessmentSession::with('evaluation')
            ->findOrFail($session);

        $learnerId = Learner::where('users_id', $request->user()->id)->value('id');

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

        try {
            $roadmap = $roadmapService->generateForRiasec(
                $assessment->evaluation,
                $validated['onet_soc_code']
            );

            return response()->json([
                'success' => true,
                'message' => 'Career roadmap generated successfully.',
                'data' => $roadmap,
            ]);
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
