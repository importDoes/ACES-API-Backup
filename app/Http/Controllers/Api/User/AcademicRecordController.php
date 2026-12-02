<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicRecordRequest;
use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;

class AcademicRecordController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Academic records retrieved successfully.',
            'data' => AcademicRecord::with('learner.user.userDetails')->paginate(15),
        ]);
    }

    public function store(AcademicRecordRequest $request): JsonResponse
    {
        $record = AcademicRecord::create($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Academic record created successfully.',
            'data' => $record,
        ], 201);
    }

    public function show(AcademicRecord $academicRecord): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Academic record retrieved successfully.',
            'data' => $academicRecord->load('learner.user.userDetails'),
        ]);
    }

    public function update(
        AcademicRecordRequest $request,
        AcademicRecord $academicRecord
    ): JsonResponse {
        $academicRecord->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Academic record updated successfully.',
            'data' => $academicRecord->fresh(),
        ]);
    }

    public function destroy(AcademicRecord $academicRecord): JsonResponse
    {
        $academicRecord->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Academic record deleted successfully.',
        ]);
    }
}
