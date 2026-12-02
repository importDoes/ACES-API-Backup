<?php

namespace App\Http\Controllers\Api\Assessment;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssessmentQuestionRequest;
use App\Models\AssessmentQuestion;
use Illuminate\Http\JsonResponse;

class AssessmentQuestionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment questions retrieved successfully.',
            'data' => AssessmentQuestion::with([
                'indicator.dimension',
                'options' => function ($query) {
                    $query->orderBy('order_number');
                },
            ])
                ->where('is_active', true)
                ->orderBy('order_number')
                ->paginate(100),
                    ]);
    }

    public function store(AssessmentQuestionRequest $request): JsonResponse
    {
        $question = AssessmentQuestion::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment question created successfully.',
            'data' => $question->load('options'),
        ], 201);
    }

    public function show(AssessmentQuestion $assessmentQuestion): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Assessment question retrieved successfully.',
            'data' => $assessmentQuestion->load(['indicator', 'options']),
        ]);
    }

    public function update(
        AssessmentQuestionRequest $request,
        AssessmentQuestion $assessmentQuestion
    ): JsonResponse {
        $assessmentQuestion->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment question updated successfully.',
            'data' => $assessmentQuestion->fresh()->load('options'),
        ]);
    }

    public function destroy(AssessmentQuestion $assessmentQuestion): JsonResponse
    {
        $assessmentQuestion->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Assessment question deleted successfully.',
        ]);
    }
}
