<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Models\AssessmentSession;
use App\Models\AssessmentQuestion;
use App\Models\Learner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssessmentSessionController extends Controller
{
    /**
     * Get the authenticated user's learner record.
     */
    private function currentLearner(): Learner
    {
        $user = auth('api')->user();

        abort_unless($user, 401);

        return Learner::where(
            'users_id',
            $user->getAuthIdentifier()
        )->firstOrFail();
    }

    /**
     * Display only the authenticated learner's sessions.
     */
    public function index(): JsonResponse
    {
        $sessions = $this->currentLearner()
            ->assessmentSessions()
            ->with(['responses', 'evaluation'])
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment sessions retrieved successfully.',
            'data' => $sessions,
        ]);
    }

    /**
     * Create a new session for the authenticated learner.
     */
    public function store(): JsonResponse
    {
        $session = $this->currentLearner()
            ->assessmentSessions()
            ->create([
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment session created successfully.',
            'data' => $session,
        ], 201);
    }

    /**
     * Display a specific session owned by the authenticated learner.
     */
    public function show(AssessmentSession $assessmentSession): JsonResponse
    {
        abort_unless(
            $assessmentSession->learner_id === $this->currentLearner()->id,
            403
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment session retrieved successfully.',
            'data' => $assessmentSession->load([
                'learner',
                'responses',
                'evaluation',
            ]),
        ]);
    }

    /**
     * Submit answers and complete the assessment session.
     */
    public function submit(
        Request $request,
        AssessmentSession $assessmentSession
    ): JsonResponse {
        $learner = $this->currentLearner();

        // Verify session ownership.
        abort_unless(
            $assessmentSession->learner_id === $learner->id,
            403,
            'You are not authorized to submit this assessment.'
        );

        // Validate submitted answers.
        $validated = $request->validate([
            'responses' => ['required', 'array', 'min:1'],
            'responses.*.assessment_question_id' => [
                'required',
                'integer',
                'distinct',
                'exists:assessment_questions,id',
            ],
            'responses.*.assessment_option_id' => [
                'required',
                'integer',
                'exists:assessment_options,id',
            ],
        ]);

        return DB::transaction(function () use (
            $validated,
            $assessmentSession
        ) {
            // Lock the session to prevent concurrent submissions.
            $session = AssessmentSession::query()
                ->whereKey($assessmentSession->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Check the latest session status inside the transaction.
            abort_unless(
                $session->status === 'in_progress',
                409,
                'This assessment session is not available for submission.'
            );

            $responses = collect($validated['responses']);

            // Get all active and required questions.
            $requiredQuestionIds = AssessmentQuestion::query()
                ->where('is_active', true)
                ->where('is_required', true)
                ->pluck('id');

            // Check whether all required questions were answered.
            $submittedQuestionIds = $responses->pluck(
                'assessment_question_id'
            );

            $missingQuestions = $requiredQuestionIds->diff(
                $submittedQuestionIds
            );

            if ($missingQuestions->isNotEmpty()) {
                abort(
                    422,
                    'Please answer all required assessment questions.'
                );
            }

            // Save each answer.
            foreach ($responses as $response) {
                $question = AssessmentQuestion::query()
                    ->where('is_active', true)
                    ->findOrFail($response['assessment_question_id']);

                // Ensure the selected option belongs to the question.
                $option = $question->options()
                    ->findOrFail($response['assessment_option_id']);

                $session->responses()->updateOrCreate(
                    [
                        'assessment_question_id' => $question->id,
                    ],
                    [
                        'assessment_option_id' => $option->id,
                        'answer_text' => null,
                        'numeric_answer' => null,
                    ]
                );
            }

            // Complete the session after successful answer validation.
            $session->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Assessment submitted successfully.',
                'data' => $session->fresh()->load('responses'),
            ]);
        });
    }
}
