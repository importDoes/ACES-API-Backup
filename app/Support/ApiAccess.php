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
        'guidance',
        'als_coordinator',
        'teacher',
        'principal',
    ];

    public static function user(Request $request): ?User
    {
        return $request->user('api')?->loadMissing('userDetails.role');
    }

    public static function isStaff(?User $user): bool
    {
        $slug = $user?->userDetails?->role?->slug;

        return $slug !== null && in_array($slug, self::STAFF_ROLES, true);
    }

    public static function forbidden(string $message = 'Forbidden.'): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 403);
    }
}
