<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiAccess
{
    public const STAFF_ROLES = [
        'superadmin',
        'admin',
        'teacher',
    ];

    public static function user(Request $request): ?User
    {
        return $request->user('api')?->loadMissing('userDetails.role');
    }

    public static function isActive(?User $user): bool
    {
        return $user !== null && ($user->is_active ?? true) === true;
    }

    public static function isStaff(?User $user): bool
    {
        if (! self::isActive($user)) {
            return false;
        }

        $slug = $user?->userDetails?->role?->slug;

        return $slug !== null && in_array($slug, self::STAFF_ROLES, true);
    }

    public static function isSuperadmin(?User $user): bool
    {
        if (! self::isActive($user)) {
            return false;
        }

        return $user?->userDetails?->role?->slug === 'superadmin';
    }

    public static function isTeacher(?User $user): bool
    {
        if (! self::isActive($user)) {
            return false;
        }

        return $user?->userDetails?->role?->slug === 'teacher';
    }

    public static function advisoryLearnerIds(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $sectionIds = \App\Models\Section::where('adviser_user_id', $user->id)
            ->pluck('id')
            ->all();

        if (empty($sectionIds)) {
            return [];
        }

        return \App\Models\Learner::whereIn('section_id', $sectionIds)
            ->pluck('id')
            ->all();
    }

    public static function hasPermission(?User $user, string $action): bool
    {
        if (! self::isActive($user)) {
            return false;
        }

        if (self::isSuperadmin($user)) {
            return true;
        }

        $user->loadMissing('userDetails.role.permissions');

        return $user->userDetails?->role?->permissions
            ?->contains('action', $action) ?? false;
    }

    public static function forbidden(string $message = 'Forbidden.'): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 403);
    }
}
