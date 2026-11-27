<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssessmentResponseRequest;
use App\Models\AssessmentResponse;
use Illuminate\Http\JsonResponse;

class AssessmentResponseController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment responses retrieved successfully.',
            'data' => AssessmentResponse::with([
                'assessmentSession',
                'question',
                'option',
            ])->paginate(15),
        ]);
    }

    public function store(AssessmentResponseRequest $request): JsonResponse
    {
        $response = AssessmentResponse::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response saved successfully.',
            'data' => $response,
        ], 201);
    }

    public function show(AssessmentResponse $assessmentResponse): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response retrieved successfully.',
            'data' => $assessmentResponse->load([
                'assessmentSession',
                'question',
                'option',
            ]),
        ]);
    }

    public function update(
        AssessmentResponseRequest $request,
        AssessmentResponse $assessmentResponse
    ): JsonResponse {
        $assessmentResponse->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response updated successfully.',
            'data' => $assessmentResponse->fresh(),
        ]);
    }

    public function destroy(AssessmentResponse $assessmentResponse): JsonResponse
    {
        $assessmentResponse->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment response deleted successfully.',
        ]);
    }
}
