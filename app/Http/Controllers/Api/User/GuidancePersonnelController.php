<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuidancePersonnelRequest;
use App\Models\GuidancePersonnel;
use Illuminate\Http\JsonResponse;

class GuidancePersonnelController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Guidance personnel retrieved successfully.',
            'data' => GuidancePersonnel::with('user.userDetails')->paginate(15),
        ]);
    }

    public function store(GuidancePersonnelRequest $request): JsonResponse
    {
        $personnel = GuidancePersonnel::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Guidance personnel created successfully.',
            'data' => $personnel->load('user.userDetails'),
        ], 201);
    }

    public function show(GuidancePersonnel $guidancePersonnel): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Guidance personnel retrieved successfully.',
            'data' => $guidancePersonnel->load([
                'user.userDetails',
                'guidanceReviews',
            ]),
        ]);
    }

    public function update(
        GuidancePersonnelRequest $request,
        GuidancePersonnel $guidancePersonnel
    ): JsonResponse {
        $guidancePersonnel->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Guidance personnel updated successfully.',
            'data' => $guidancePersonnel->fresh()->load('user.userDetails'),
        ]);
    }

    public function destroy(GuidancePersonnel $guidancePersonnel): JsonResponse
    {
        $guidancePersonnel->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Guidance personnel deleted successfully.',
        ]);
    }
}
