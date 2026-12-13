<?php

namespace App\Http\Controllers;

use App\Models\Learner;
use App\Http\Requests\LearnerRequest;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LearnerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = ApiAccess::user($request);
        $query = Learner::with(['user.userDetails.address', 'academicRecords']);

        if (!ApiAccess::isStaff($user)) {
            $query->where('users_id', $user?->id);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Learners retrieved successfully.',
            'data' => $query->paginate(15),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(LearnerRequest $request): JsonResponse
    {
        $learner = Learner::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Learner created successfully.',
            'data' => $learner->load('user.userDetails'),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Learner $learner): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Learner retrieved successfully.',
            'data' => $learner->load([
                'user.userDetails.address',
                'academicRecords',
                'assessmentSessions',
            ]),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Learner $learner)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Learner $learner): JsonResponse
    {
        $learner->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Learner updated successfully.',
            'data' => $learner->fresh()->load('user.userDetails'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Learner $learner): JsonResponse
    {
        $learner->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Learner deleted successfully.',
        ]);
    }
}
