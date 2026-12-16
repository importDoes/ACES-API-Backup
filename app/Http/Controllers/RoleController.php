<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json([
            'data' => Role::with('permissions')->get(),
            'status' => 'success',
            'message' => 'Roles retrieved successfully.',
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
    public function store(RoleRequest $request)
    {
        $validated = $request->validated();

        try {
            DB::beginTransaction();
            $role = Role::create($validated);
            DB::commit();

            return response()->json([
                'status' => 'success',
                'data' => $role,
                'message' => 'Role Registration Successful',
            ], 201);
        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Role $role)
    {
        return response()->json([
            'status' => 'success',
            'data' => $role,
            'message' => 'Role ID'.$role->id.'retrieved successfully',
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Role $role)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RoleRequest $request, Role $role)
    {
        $validated = $request->validated();

        if ($role->slug === 'superadmin' && ($validated['slug'] ?? $role->slug) !== 'superadmin') {
            return response()->json([
                'status' => 'error',
                'message' => 'The superadmin role slug cannot be changed.',
            ], 422);
        }

        $role->update($validated);

        return response()->json([
            'status' => 'success',
            'data' => $role->fresh()->load('permissions'),
            'message' => 'Role updated successfully.',
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role)
    {
        if ($role->slug === 'superadmin') {
            return response()->json([
                'status' => 'error',
                'message' => 'The superadmin role cannot be deleted.',
            ], 422);
        }

        $role->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Role deleted successfully',
        ]);
    }
}
