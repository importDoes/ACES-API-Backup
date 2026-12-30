<?php

namespace App\Http\Controllers;

use App\Models\UserDetail;
use App\Support\ApiAccess;
use Illuminate\Http\Request;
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

        if (ApiAccess::isTeacher($user)) {
            $advisoryUserIds = \App\Models\Learner::whereIn('id', ApiAccess::advisoryLearnerIds($user))
                ->pluck('users_id')
                ->all();
            if (empty($advisoryUserIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('user_id', $advisoryUserIds);
            }
        } elseif (! ApiAccess::isStaff($user)) {
            $query->where('user_id', $user?->id);
        }

        return response()->json([
            'data' => $query->get(),
            'status' => 'success',
            'message' => 'User details retrieved successfully',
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
        if (ApiAccess::isTeacher($user)) {
            $advisoryUserIds = \App\Models\Learner::whereIn('id', ApiAccess::advisoryLearnerIds($user))
                ->pluck('users_id')
                ->all();
            if (! in_array((int) $userDetail->user_id, array_map('intval', $advisoryUserIds), true)) {
                return ApiAccess::forbidden();
            }
        } elseif (! ApiAccess::isStaff($user) && $userDetail->user_id !== $user?->id) {
            return ApiAccess::forbidden();
        }

        return response()->json([
            'status' => 'success',
            'data' => UserDetail::with(['user', 'address', 'role'])->find($userDetail->id),
            'message' => 'User Detail ID'.$userDetail->id.'retrieved successfully',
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
        if (ApiAccess::isTeacher($user)) {
            return ApiAccess::forbidden('Teachers cannot modify student profiles.');
        }
        if (! ApiAccess::isStaff($user) && $userDetail->user_id !== $user?->id) {
            return ApiAccess::forbidden();
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'age' => ['sometimes', 'string', 'max:10'],
            'gender' => ['sometimes', 'string', 'max:50'],
            'address_id' => ['sometimes', 'integer', 'exists:addresses,id'],
            'birthdate' => ['sometimes', 'string', 'max:50'],
            'contact_number' => ['sometimes', 'string', 'max:50'],
            'parent_guardian_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'guardian_contact_number' => ['sometimes', 'nullable', 'string', 'max:50'],
        ]);

        if (! ApiAccess::isStaff($user)) {
            unset($validated['user_id']);
        }
        if (! ApiAccess::isSuperadmin($user)) {
            unset($validated['role_id']);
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
        if (! ApiAccess::isStaff($user) && $userDetail->user_id !== $user?->id) {
            return ApiAccess::forbidden();
        }

        $userDetail->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'User Detail deleted successfully',
        ]);
    }

    /**
     * Allow an authenticated student to update only their approved profile fields.
     */
    public function updateOwnProfile(Request $request)
    {
        $user = ApiAccess::user($request);

        if (! $user || ! $user->userDetails) {
            return ApiAccess::forbidden('User profile not found.');
        }

        $protectedKeys = ['name', 'lrn', 'birthdate', 'age', 'gender', 'email', 'role_id', 'section_id'];
        foreach ($protectedKeys as $key) {
            if ($request->has($key)) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Field '{$key}' cannot be modified by students.",
                ], 422);
            }
        }

        $validated = $request->validate([
            'contact_number' => ['sometimes', 'required', 'string', 'max:20'],
            'parent_guardian_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'guardian_contact_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'array'],
            'address.address_number' => ['nullable', 'string', 'max:255'],
            'address.street' => ['sometimes', 'required', 'string', 'max:255'],
            'address.barangay' => ['sometimes', 'required', 'string', 'max:255'],
            'address.district' => ['nullable', 'string', 'max:255'],
            'address.municipality' => ['sometimes', 'required', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:255'],
            'address.province' => ['sometimes', 'required', 'string', 'max:255'],
            'address.zip_code' => ['sometimes', 'required', 'string', 'regex:/^\d{4}$/'],
        ]);

        $detail = $user->userDetails;

        if (isset($validated['address'])) {
            $addrData = $validated['address'];
            $existingAddress = $detail->address;
            $isShared = $existingAddress && UserDetail::where('address_id', $existingAddress->id)->count() > 1;

            if (! $existingAddress || $isShared) {
                $newAddress = \App\Models\Address::create([
                    'address_number' => $addrData['address_number'] ?? ($existingAddress->address_number ?? ''),
                    'street' => $addrData['street'] ?? ($existingAddress->street ?? ''),
                    'barangay' => $addrData['barangay'] ?? ($existingAddress->barangay ?? ''),
                    'district' => $addrData['district'] ?? ($existingAddress->district ?? ''),
                    'municipality' => $addrData['municipality'] ?? ($existingAddress->municipality ?? ''),
                    'city' => $addrData['city'] ?? ($existingAddress->city ?? ''),
                    'province' => $addrData['province'] ?? ($existingAddress->province ?? ''),
                    'zip_code' => $addrData['zip_code'] ?? ($existingAddress->zip_code ?? '0000'),
                ]);
                $detail->address_id = $newAddress->id;
            } else {
                $existingAddress->update($addrData);
            }
        }

        foreach (['contact_number', 'parent_guardian_name', 'guardian_contact_number'] as $field) {
            if (array_key_exists($field, $validated)) {
                $detail->{$field} = $validated[$field];
            }
        }

        $detail->save();

        return response()->json([
            'status' => 'success',
            'data' => $detail->fresh('address', 'role'),
        ]);
    }
}
