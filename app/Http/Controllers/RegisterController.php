<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\Address;
use App\Models\Role;
use App\Models\User;
use App\Models\Learner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class RegisterController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $authUser = $request->user('api')?->load('userDetails.role');
        $roleSlug = $authUser?->userDetails?->role?->slug;
        $allowedRoles = ['superadmin', 'admin', 'teacher'];

        if (!$authUser || !in_array($roleSlug, $allowedRoles, true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only authorized personnel can register students.',
            ], 403);
        }

        $validated = $request->validated();

        try {
            $user = DB::transaction(function () use ($validated) {

                // Retrieve Student Role
                $role = Role::where('slug', 'student')->firstOrFail();

                // Create Address
                $addressData = $validated['address'];
                $addressData['address_number'] = $addressData['address_number'] ?? '';
                $addressData['district'] = $addressData['district'] ?? '';
                $addressData['city'] = $addressData['city'] ?? '';
                $address = Address::create($addressData);

                // Create User Account
                $user = User::create([
                    'lrn' => $validated['lrn'],
                    'password_hash' => Hash::make($validated['password']),
                ]);
                $user->must_change_password = true;
                $user->save();

                // Create Learner Profile
                Learner::create([
                    'users_id' => $user->id,
                    'lrn' => $user->lrn,
                ]);

                // Create User Details
                $computedAge = \Carbon\Carbon::parse($validated['birthdate'])->age;
                $user->userDetails()->create([
                    'role_id' => $role->id,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'age' => $computedAge,
                    'gender' => $validated['gender'],
                    'address_id' => $address->id,
                    'birthdate' => $validated['birthdate'],
                    'contact_number' => $validated['contact_number'],
                    'parent_guardian_name' => $validated['parent_guardian_name'],
                    'guardian_contact_number' => $validated['guardian_contact_number'],
                ]);

                return $user;
            });

            // Load User Details and Address
            $user->load('userDetails.role', 'userDetails.address');

            return response()->json([
                'status' => 'success',
                'data' => $user,
                'message' => 'User registration successful.',
            ], 201);

        } catch (Throwable $e) {

            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong during registration.',
            ], 500);
        }
    }
}
