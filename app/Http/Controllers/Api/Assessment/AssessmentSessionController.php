<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssessmentSessionRequest;
use App\Models\AssessmentSession;
use App\Models\Learner;
use Illuminate\Http\JsonResponse;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentOption;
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
     * Create a session for the authenticated learner.
     */
    public function store(AssessmentSessionRequest $request): JsonResponse
    {
        $session = $this->currentLearner()
            ->assessmentSessions()
            ->create($request->validated());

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
     * Update a session owned by the authenticated learner.
     */
    public function update(
        AssessmentSessionRequest $request,
        AssessmentSession $assessmentSession
    ): JsonResponse {
        abort_unless(
            $assessmentSession->learner_id === $this->currentLearner()->id,
            403
        );

        $assessmentSession->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment session updated successfully.',
            'data' => $assessmentSession->fresh(),
        ]);
    }

    /**
     * Delete a session owned by the authenticated learner.
     */
    public function destroy(AssessmentSession $assessmentSession): JsonResponse
    {
        abort_unless(
            $assessmentSession->learner_id === $this->currentLearner()->id,
            403
        );

        $assessmentSession->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment session deleted successfully.',
        ]);
    }

        /**
     * Submit all answers and complete the assessment session.
     */
    public function submit(
        Request $request,
        AssessmentSession $assessmentSession
    ): JsonResponse {
        $learner = $this->currentLearner();

        // Verify that the session belongs to the authenticated learner.
        abort_unless(
            $assessmentSession->learner_id === $learner->id,
            403,
            'You are not authorized to submit this assessment.'
        );

        // Prevent submitting an already completed or cancelled session.
        abort_unless(
            $assessmentSession->status === 'in_progress',
            409,
            'This assessment session is not available for submission.'
        );

        // Validate the submitted answers.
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
            $responses = collect($validated['responses']);

            // Get all required and active questions.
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

                // Verify that the selected option belongs to this question.
                $option = AssessmentOption::query()
                    ->where('assessment_question_id', $question->id)
                    ->findOrFail($response['assessment_option_id']);

                $assessmentSession->responses()->updateOrCreate(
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

            // Mark the session as completed only after all answers are saved.
            $assessmentSession->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Assessment submitted successfully.',
                'data' => $assessmentSession->fresh()->load('responses'),
            ]);
        });
    }
}
