<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssessmentSessionRequest;
use App\Models\AssessmentSession;
use Illuminate\Http\JsonResponse;

class AssessmentSessionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment sessions retrieved successfully.',
            'data' => AssessmentSession::with('learner')->paginate(15),
        ]);
    }

    public function store(AssessmentSessionRequest $request): JsonResponse
    {
        $session = AssessmentSession::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment session created successfully.',
            'data' => $session,
        ], 201);
    }

    public function show(AssessmentSession $assessmentSession): JsonResponse
    {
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

    public function update(
        AssessmentSessionRequest $request,
        AssessmentSession $assessmentSession
    ): JsonResponse {
        $assessmentSession->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment session updated successfully.',
            'data' => $assessmentSession->fresh(),
        ]);
    }

    public function destroy(AssessmentSession $assessmentSession): JsonResponse
    {
        $assessmentSession->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment session deleted successfully.',
        ]);
    }
}
