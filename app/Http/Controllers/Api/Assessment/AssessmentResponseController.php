<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssessmentResponseRequest;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentResponse;
use App\Models\Learner;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AssessmentResponseController extends Controller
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
     * Verify response ownership and return its session.
     */
    private function authorizeResponse(
        AssessmentResponse $assessmentResponse
    ) {
        $session = $assessmentResponse->session;

        abort_unless(
            $session &&
            $session->learner_id === $this->currentLearner()->id,
            403,
            'You are not authorized to access this response.'
        );

        return $session;
    }

    /**
     * Ensure the session is still accepting responses.
     */
    private function ensureSessionInProgress($session): void
    {
        abort_unless(
            $session->status === 'in_progress',
            409,
            'Responses cannot be modified because this assessment session is not in progress.'
        );
    }

    /**
     * Display only the authenticated learner's responses.
     */
    public function index(): JsonResponse
    {
        $learner = $this->currentLearner();

        $responses = AssessmentResponse::whereHas(
            'session',
            fn ($query) => $query->where(
                'learner_id',
                $learner->id
            )
        )
            ->with(['session', 'question', 'option'])
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment responses retrieved successfully.',
            'data' => $responses,
        ]);
    }

    /**
     * Save or update a response in the authenticated learner's session.
     */
    public function store(
        AssessmentResponseRequest $request
    ): JsonResponse {
        $learner = $this->currentLearner();
        $data = $request->validated();

        $response = DB::transaction(function () use ($learner, $data) {
            $session = $learner->assessmentSessions()
                ->whereKey($data['assessment_session_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSessionInProgress($session);

            $question = AssessmentQuestion::query()
                ->where('is_active', true)
                ->findOrFail($data['assessment_question_id']);

            if (!empty($data['assessment_option_id'])) {
                $question->options()
                    ->findOrFail($data['assessment_option_id']);
            }

            $existingResponse = $session->responses()
                ->where(
                    'assessment_question_id',
                    $question->id
                )
                ->first();

            $responseData = [];

            foreach ([
                'assessment_option_id',
                'answer_text',
                'numeric_answer',
            ] as $field) {
                if (array_key_exists($field, $data)) {
                    $responseData[$field] = $data[$field];
                }
            }

            return $session->responses()->updateOrCreate(
                [
                    'assessment_question_id' => $question->id,
                ],
                $responseData
            );
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response saved successfully.',
            'data' => $response->load([
                'session',
                'question',
                'option',
            ]),
        ]);
    }

    /**
     * Display a response owned by the authenticated learner.
     */
    public function show(
        AssessmentResponse $assessmentResponse
    ): JsonResponse {
        $this->authorizeResponse($assessmentResponse);

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response retrieved successfully.',
            'data' => $assessmentResponse->load([
                'session',
                'question',
                'option',
            ]),
        ]);
    }

    /**
     * Update a response while its session is in progress.
     */
    public function update(
        AssessmentResponseRequest $request,
        AssessmentResponse $assessmentResponse
    ): JsonResponse {
        $data = $request->validated();

        $response = DB::transaction(function () use (
            $assessmentResponse,
            $data
        ) {
            $session = $this->authorizeResponse($assessmentResponse);

            $session = $session->newQuery()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSessionInProgress($session);

            if (
                array_key_exists('assessment_option_id', $data) &&
                $data['assessment_option_id'] !== null
            ) {
                $assessmentResponse->question->options()
                    ->findOrFail($data['assessment_option_id']);
            }

            $responseData = [];

            foreach ([
                'assessment_option_id',
                'answer_text',
                'numeric_answer',
            ] as $field) {
                if (array_key_exists($field, $data)) {
                    $responseData[$field] = $data[$field];
                }
            }

            $assessmentResponse->update($responseData);

            return $assessmentResponse->fresh()->load([
                'session',
                'question',
                'option',
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response updated successfully.',
            'data' => $response,
        ]);
    }

    /**
     * Delete a response only while its session is in progress.
     */
    public function destroy(
        AssessmentResponse $assessmentResponse
    ): JsonResponse {
        DB::transaction(function () use ($assessmentResponse) {
            $session = $this->authorizeResponse($assessmentResponse);

            $session = $session->newQuery()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSessionInProgress($session);

            $assessmentResponse->delete();
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response deleted successfully.',
        ]);
    }
}
