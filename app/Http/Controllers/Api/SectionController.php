<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Learner;
use App\Models\Section;
use App\Models\User;
use App\Support\ApiAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    private function isAdminOrSuperadmin(?User $user): bool
    {
        $slug = $user?->userDetails?->role?->slug;

        return $user && ApiAccess::isActive($user) && in_array($slug, ['admin', 'superadmin'], true);
    }

    public function index(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);

        if (! ApiAccess::isStaff($user)) {
            return ApiAccess::forbidden('Unauthorized.');
        }

        $query = Section::with(['adviser.userDetails', 'learners.user.userDetails']);

        if (ApiAccess::isTeacher($user)) {
            $query->where('adviser_user_id', $user->id);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = ApiAccess::user($request);
        if (! $this->isAdminOrSuperadmin($user)) {
            return ApiAccess::forbidden('Only administrators can create sections.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'school_year' => ['nullable', 'string', 'max:30'],
            'adviser_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $section = Section::create($validated);

        return response()->json([
            'status' => 'success',
            'data' => $section,
        ], 201);
    }

    public function assignAdviser(Request $request, Section $section): JsonResponse
    {
        $user = ApiAccess::user($request);
        if (! $this->isAdminOrSuperadmin($user)) {
            return ApiAccess::forbidden('Only administrators can assign advisers.');
        }

        $validated = $request->validate([
            'adviser_user_id' => ['required', 'exists:users,id'],
        ]);

        $adviser = User::with('userDetails.role')->findOrFail($validated['adviser_user_id']);
        if ($adviser->userDetails?->role?->slug !== 'teacher') {
            return response()->json([
                'status' => 'error',
                'message' => 'Selected user must have the teacher role.',
            ], 422);
        }

        $section->update(['adviser_user_id' => $adviser->id]);

        return response()->json([
            'status' => 'success',
            'data' => $section->fresh(),
        ]);
    }

    public function assignStudent(Request $request, Section $section): JsonResponse
    {
        $user = ApiAccess::user($request);
        if (! $this->isAdminOrSuperadmin($user)) {
            return ApiAccess::forbidden('Only administrators can assign students to sections.');
        }

        $validated = $request->validate([
            'learner_id' => ['required', 'exists:learners,id'],
        ]);

        $learner = Learner::findOrFail($validated['learner_id']);
        $learner->section_id = $section->id;
        $learner->save();

        return response()->json([
            'status' => 'success',
            'data' => $learner->fresh(),
        ]);
    }
}
