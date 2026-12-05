<?php

namespace App\Http\Controllers;

use App\Models\UserDetail;
use App\Support\ApiAccess;
use Illuminate\Http\Request;
use App\Http\Requests\StudentDetailRequest;
use Illuminate\Support\Facades\DB;

class UserDetailController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = ApiAccess::user($request);
        $query = UserDetail::with(['user', 'address', 'role']);

        if (!ApiAccess::isStaff($user)) {
            $query->where('user_id', $user?->id);
        }

        return response()->json([
            'data' => $query->get(),
            'status' => 'success',
            'message' => "User details retrieved successfully"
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
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, UserDetail $userDetail)
    {
        $user = ApiAccess::user($request);
        if (!ApiAccess::isStaff($user) && $userDetail->user_id !== $user?->id) {
            return ApiAccess::forbidden();
        }

        return response()->json([
            'status' => 'success',
            'data' => UserDetail::with(['user', 'address', 'role'])->find($userDetail->id),
            'message' => "User Detail ID" . $userDetail->id . "retrieved successfully"
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(UserDetail $userDetail)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, UserDetail $userDetail)
    {
        $user = ApiAccess::user($request);
        if (!ApiAccess::isStaff($user) && $userDetail->user_id !== $user?->id) {
            return ApiAccess::forbidden();
        }

        $validated = $request->validated();
        if (!ApiAccess::isStaff($user)) {
            unset($validated['user_id'], $validated['role_id']);
        }

        try {
            DB::beginTransaction();
            $userDetail->update($validated);
            DB::commit();

            return response()->json([
                'status' => 'success',
                'data' => $userDetail->fresh(),
                'message' => 'User Detail updated successfully.',
            ], 200);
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
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, UserDetail $userDetail)
    {
        $user = ApiAccess::user($request);
        if (!ApiAccess::isStaff($user) && $userDetail->user_id !== $user?->id) {
            return ApiAccess::forbidden();
        }

        $userDetail->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'User Detail deleted successfully',
        ]);
    }
}
