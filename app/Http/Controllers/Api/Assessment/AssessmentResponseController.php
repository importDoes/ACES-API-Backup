<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssessmentResponseRequest;
use App\Models\AssessmentResponse;
use App\Models\AssessmentSession;
use App\Models\Learner;
use Illuminate\Http\JsonResponse;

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
     * Display only the authenticated learner's responses.
     */
    public function index(): JsonResponse
    {
        $learner = $this->currentLearner();

        $responses = AssessmentResponse::whereHas(
            'session',
            fn ($query) => $query->where('learner_id', $learner->id)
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
     * Save a response to the authenticated learner's session.
     */
    public function store(AssessmentResponseRequest $request): JsonResponse
    {
        $learner = $this->currentLearner();

        $data = $request->validated();

        $session = $learner->assessmentSessions()
            ->findOrFail($data['assessment_session_id']);

        unset($data['assessment_session_id']);

        $response = $session->responses()->create($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response saved successfully.',
            'data' => $response->load([
                'session',
                'question',
                'option',
            ]),
        ], 201);
    }

    /**
     * Display a response owned by the authenticated learner.
     */
    public function show(AssessmentResponse $assessmentResponse): JsonResponse
    {
        abort_unless(
            $assessmentResponse->session()
                ->where('learner_id', $this->currentLearner()->id)
                ->exists(),
            403
        );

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
     * Update a response owned by the authenticated learner.
     */
    public function update(
        AssessmentResponseRequest $request,
        AssessmentResponse $assessmentResponse
    ): JsonResponse {
        abort_unless(
            $assessmentResponse->session()
                ->where('learner_id', $this->currentLearner()->id)
                ->exists(),
            403
        );

        $assessmentResponse->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response updated successfully.',
            'data' => $assessmentResponse->fresh()->load([
                'session',
                'question',
                'option',
            ]),
        ]);
    }

    /**
     * Delete a response owned by the authenticated learner.
     */
    public function destroy(AssessmentResponse $assessmentResponse): JsonResponse
    {
        abort_unless(
            $assessmentResponse->session()
                ->where('learner_id', $this->currentLearner()->id)
                ->exists(),
            403
        );

        $assessmentResponse->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response deleted successfully.',
        ]);
    }
}
