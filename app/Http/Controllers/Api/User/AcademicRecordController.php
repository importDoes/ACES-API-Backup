<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicRecordRequest;
use App\Models\AcademicRecord;
use App\Models\Learner;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicRecordController extends Controller
{
    /**
     * Display academic records.
     * Staff can view all records; students can only view their own.
     */
    public function index(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);

        $query = AcademicRecord::with('learner.user.userDetails');

        if (!ApiAccess::isStaff($user)) {
            $query->whereHas('learner', function ($q) use ($user) {
                $q->where('users_id', $user?->id);
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Academic records retrieved successfully.',
            'data' => $query->paginate(15),
        ]);
    }

    /**
     * Create an academic record.
     * Students can only create records under their own learner account.
     */
    public function store(AcademicRecordRequest $request): JsonResponse
    {
        $user = ApiAccess::user($request);
        $validated = $request->validated();

        if (!ApiAccess::isStaff($user)) {
            $learner = Learner::find($validated['learner_id'] ?? null);

            if (!$learner || $learner->users_id !== $user?->id) {
                return ApiAccess::forbidden();
            }
        }

        $record = AcademicRecord::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Academic record created successfully.',
            'data' => $record,
        ], 201);
    }

    /**
     * Display a specific academic record.
     */
    public function show(
        Request $request,
        AcademicRecord $academicRecord
    ): JsonResponse {
        $user = ApiAccess::user($request);

        if (
            !ApiAccess::isStaff($user) &&
            $academicRecord->learner?->users_id !== $user?->id
        ) {
            return ApiAccess::forbidden();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Academic record retrieved successfully.',
            'data' => $academicRecord->load('learner.user.userDetails'),
        ]);
    }

    /**
     * Update an academic record.
     */
    public function update(
        AcademicRecordRequest $request,
        AcademicRecord $academicRecord
    ): JsonResponse {
        $user = ApiAccess::user($request);

        if (
            !ApiAccess::isStaff($user) &&
            $academicRecord->learner?->users_id !== $user?->id
        ) {
            return ApiAccess::forbidden();
        }

        $validated = $request->validated();

        if (!ApiAccess::isStaff($user) && isset($validated['learner_id'])) {
            $learner = Learner::find($validated['learner_id']);

            if (!$learner || $learner->users_id !== $user?->id) {
                return ApiAccess::forbidden();
            }
        }

        $academicRecord->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Academic record updated successfully.',
            'data' => $academicRecord->fresh(),
        ]);
    }

    /**
     * Delete an academic record.
     */
    public function destroy(
        Request $request,
        AcademicRecord $academicRecord
    ): JsonResponse {
        $user = ApiAccess::user($request);

        if (
            !ApiAccess::isStaff($user) &&
            $academicRecord->learner?->users_id !== $user?->id
        ) {
            return ApiAccess::forbidden();
        }

        $academicRecord->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Academic record deleted successfully.',
        ]);
    }
}
