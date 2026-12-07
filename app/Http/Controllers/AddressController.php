<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Support\ApiAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\AddressRequest;

class AddressController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = ApiAccess::user($request);
        $query = Address::query();

        if (!ApiAccess::isStaff($user)) {
            $query->where('id', $user?->userDetails?->address_id ?? 0);
        }

        return response()->json([
            'data' => $query->get(),
            'status' => 'success',
            'message' => "Address retrieved successfully"
        ]);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(AddressRequest $request)
    {
        $user = ApiAccess::user($request);
        if (!ApiAccess::isStaff($user) && $user?->userDetails?->address_id !== null) {
            return ApiAccess::forbidden('Students cannot create additional addresses.');
        }

        $validated = $request->validated();

        try {
            DB::beginTransaction();
            $address = Address::create($validated);
            DB::commit();

            return response()->json([
                'status' => 'success',
                'data' => $address,
                'message' => 'Address Registration Successful',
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
    public function show(Request $request, Address $address)
    {
        $user = ApiAccess::user($request);
        if (!ApiAccess::isStaff($user) && $user?->userDetails?->address_id !== $address->id) {
            return ApiAccess::forbidden();
        }

        return response()->json([
            'status' => 'success',
            'data' => $address,
            'message' => "Address ID" . $address->id . "retrieved successfully"
        ]);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Address $address)
    {
        $user = ApiAccess::user($request);
        if (!ApiAccess::isStaff($user) && $user?->userDetails?->address_id !== $address->id) {
            return ApiAccess::forbidden();
        }

        $validated = $request->validated();

        try {
            DB::beginTransaction();
            $address->update($validated);
            DB::commit();

            return response()->json([
                'status' => 'success',
                'data' => $address->fresh(),
                'message' => 'Address updated successfully.',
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
    public function destroy(Request $request, Address $address)
    {
        $user = ApiAccess::user($request);
        if (!ApiAccess::isStaff($user) && $user?->userDetails?->address_id !== $address->id) {
            return ApiAccess::forbidden();
        }

        if (\App\Models\UserDetail::where('address_id', $address->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete address because it is still referenced by user details.',
            ], 409);
        }

        $address->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Address deleted successfully',
        ]);
    }
}
