<?php

namespace App\Http\Controllers\Api\Guidance;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuidanceReviewRequest;
use App\Models\GuidanceReview;
use Illuminate\Http\JsonResponse;

class GuidanceReviewController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Guidance reviews retrieved successfully.',
            'data' => GuidanceReview::with([
                'evaluation',
                'guidancePersonnel.user.userDetails',
            ])->paginate(15),
        ]);
    }

    public function store(GuidanceReviewRequest $request): JsonResponse
    {
        $review = GuidanceReview::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Guidance review submitted successfully.',
            'data' => $review,
        ], 201);
    }

    public function show(GuidanceReview $guidanceReview): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Guidance review retrieved successfully.',
            'data' => $guidanceReview->load([
                'evaluation',
                'guidancePersonnel.user.userDetails',
            ]),
        ]);
    }

    public function update(
        GuidanceReviewRequest $request,
        GuidanceReview $guidanceReview
    ): JsonResponse {
        $guidanceReview->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Guidance review updated successfully.',
            'data' => $guidanceReview->fresh(),
        ]);
    }

    public function destroy(GuidanceReview $guidanceReview): JsonResponse
    {
        $guidanceReview->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Guidance review deleted successfully.',
        ]);
    }
}
