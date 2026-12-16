<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissionRoleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Role permission matrix retrieved successfully.',
            'data' => [
                'roles' => Role::with('permissions')->orderBy('id')->get(),
                'permissions' => Permission::orderBy('action')->get(),
            ],
        ]);
    }

    public function sync(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $permissionIds = array_values(array_unique($validated['permission_ids']));

        if ($role->slug === 'superadmin') {
            $requiredIds = Permission::whereIn('action', [
                'manage_users',
                'manage_roles',
                'manage_permissions',
            ])->pluck('id')->all();

            $permissionIds = array_values(array_unique(array_merge($permissionIds, $requiredIds)));
        }

        $role->permissions()->sync($permissionIds);

        return response()->json([
            'status' => 'success',
            'message' => 'Role permissions updated successfully.',
            'data' => $role->fresh()->load('permissions'),
        ]);
    }
}
