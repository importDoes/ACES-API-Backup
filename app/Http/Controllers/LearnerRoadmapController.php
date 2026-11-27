<?php

namespace App\Http\Controllers\Api\Roadmap;

use App\Http\Controllers\Controller;
use App\Models\LearnerRoadmap;
use Illuminate\Http\JsonResponse;

class LearnerRoadmapController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmaps retrieved successfully.',
            'data' => LearnerRoadmap::with([
                'evaluation',
                'roadmapTemplate.steps',
                'learnerRoadmapSteps',
            ])->paginate(15),
        ]);
    }

    public function show(LearnerRoadmap $learnerRoadmap): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Learner roadmap retrieved successfully.',
            'data' => $learnerRoadmap->load([
                'evaluation',
                'roadmapTemplate.steps',
                'learnerRoadmapSteps',
            ]),
        ]);
    }
}
