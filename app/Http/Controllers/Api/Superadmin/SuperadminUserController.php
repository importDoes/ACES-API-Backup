<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\GuidancePersonnel;
use App\Models\Learner;
use App\Models\Role;
use App\Models\User;
use App\Support\ApiAccess;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SuperadminUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['userDetails.role', 'userDetails.address']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('lrn', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('userDetails', function ($details) use ($search) {
                        $details->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($role = trim((string) $request->query('role', ''))) {
            $query->whereHas('userDetails.role', function ($q) use ($role) {
                $q->where('slug', $role);
            });
        }

        if ($status = trim((string) $request->query('status', ''))) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json([
            'status' => 'success',
            'message' => 'Users retrieved successfully.',
            'data' => $query->latest('id')->paginate($perPage),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lrn' => ['required', 'digits:12', Rule::unique('users', 'lrn')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email'), Rule::unique('user_details', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['sometimes', 'boolean'],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'string', 'max:50'],
            'birthdate' => ['required', 'date'],
            'contact_number' => ['required', 'string', 'max:50'],
            'parent_guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_contact_number' => ['nullable', 'string', 'max:50'],
            'address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'address' => ['nullable', 'array'],
            'address.address_number' => ['nullable', 'string', 'max:100'],
            'address.street' => ['required_with:address', 'string', 'max:255'],
            'address.barangay' => ['required_with:address', 'string', 'max:255'],
            'address.district' => ['nullable', 'string', 'max:255'],
            'address.municipality' => ['required_with:address', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:255'],
            'address.province' => ['required_with:address', 'string', 'max:255'],
            'address.zip_code' => ['required_with:address', 'string', 'max:20'],
            'personnel_type' => ['nullable', 'string', 'max:100'],
        ]);

        $role = Role::findOrFail($validated['role_id']);

        $user = DB::transaction(function () use ($validated, $role) {
            $addressId = $validated['address_id'] ?? null;

            if (! $addressId && ! empty($validated['address'])) {
                $addr = $validated['address'];
                $address = Address::create([
                    'address_number' => $addr['address_number'] ?? '',
                    'street' => $addr['street'],
                    'barangay' => $addr['barangay'],
                    'district' => $addr['district'] ?? '',
                    'municipality' => $addr['municipality'],
                    'city' => $addr['city'] ?? '',
                    'province' => $addr['province'],
                    'zip_code' => $addr['zip_code'],
                ]);
                $addressId = $address->id;
            }

            if (! $addressId) {
                $address = Address::firstOrCreate([
                    'address_number' => 'N/A',
                    'street' => 'N/A',
                    'barangay' => 'N/A',
                    'district' => 'N/A',
                    'municipality' => 'N/A',
                    'city' => 'N/A',
                    'province' => 'N/A',
                    'zip_code' => '0000',
                ]);
                $addressId = $address->id;
            }

            $user = User::create([
                'lrn' => $validated['lrn'],
                'password_hash' => Hash::make($validated['password']),
            ]);
            $user->must_change_password = true;

            $isActive = $validated['is_active'] ?? true;
            $user->email = $validated['email'] ?? null;
            $user->is_active = $isActive;
            $user->deactivated_at = $isActive ? null : now();
            $user->save();

            $user->userDetails()->create([
                'role_id' => $role->id,
                'name' => $validated['name'],
                'email' => $validated['email'] ?? null,
                'age' => (string) Carbon::parse($validated['birthdate'])->age,
                'gender' => $validated['gender'],
                'address_id' => $addressId,
                'birthdate' => $validated['birthdate'],
                'contact_number' => $validated['contact_number'],
                'parent_guardian_name' => $validated['parent_guardian_name'] ?? null,
                'guardian_contact_number' => $validated['guardian_contact_number'] ?? null,
            ]);

            $this->ensureRoleProfile($user, $role->slug, $validated['personnel_type'] ?? null);

            return $user;
        });

        return response()->json([
            'status' => 'success',
            'message' => 'User created successfully.',
            'data' => $user->load(['userDetails.role', 'userDetails.address']),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'User retrieved successfully.',
            'data' => $user->load([
                'userDetails.role.permissions',
                'userDetails.address',
                'learner',
                'guidancePersonnel',
            ]),
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $authUser = ApiAccess::user($request);
        $user->loadMissing('userDetails.role');
        $detailId = $user->userDetails?->id;

        $validated = $request->validate([
            'lrn' => ['sometimes', 'digits:12', Rule::unique('users', 'lrn')->ignore($user->id)],
            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
                Rule::unique('user_details', 'email')->ignore($detailId),
            ],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
            'role_id' => ['sometimes', 'integer', 'exists:roles,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'gender' => ['sometimes', 'string', 'max:50'],
            'birthdate' => ['sometimes', 'date'],
            'contact_number' => ['sometimes', 'string', 'max:50'],
            'parent_guardian_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'guardian_contact_number' => ['sometimes', 'nullable', 'string', 'max:50'],
            'personnel_type' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        if (array_key_exists('role_id', $validated)) {
            $newRole = Role::findOrFail($validated['role_id']);
            if ($error = $this->validateRoleChange($authUser, $user, $newRole)) {
                return $error;
            }
        }

        DB::transaction(function () use ($user, $validated) {
            $userUpdates = [];
            if (array_key_exists('lrn', $validated)) {
                $userUpdates['lrn'] = $validated['lrn'];
            }
            if (! empty($validated['password'])) {
                $userUpdates['password_hash'] = Hash::make($validated['password']);
            }
            if (! empty($userUpdates)) {
                $user->update($userUpdates);
            }
            if (array_key_exists('email', $validated)) {
                $user->email = $validated['email'];
                $user->save();
            }

            if ($user->userDetails) {
                $detailUpdates = [];
                foreach ([
                    'name',
                    'email',
                    'gender',
                    'birthdate',
                    'contact_number',
                    'parent_guardian_name',
                    'guardian_contact_number',
                    'role_id',
                ] as $field) {
                    if (array_key_exists($field, $validated)) {
                        $detailUpdates[$field] = $validated[$field];
                    }
                }
                if (array_key_exists('birthdate', $validated)) {
                    $detailUpdates['age'] = (string) Carbon::parse($validated['birthdate'])->age;
                }
                if (! empty($detailUpdates)) {
                    $user->userDetails->update($detailUpdates);
                }
            }

            if (array_key_exists('role_id', $validated)) {
                $newRole = Role::find($validated['role_id']);
                if ($newRole) {
                    $this->ensureRoleProfile($user, $newRole->slug, $validated['personnel_type'] ?? null);
                }
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'User updated successfully.',
            'data' => $user->fresh()->load(['userDetails.role', 'userDetails.address']),
        ]);
    }

    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        $authUser = ApiAccess::user($request);
        $user->loadMissing('userDetails.role');

        $validated = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $nextActive = array_key_exists('is_active', $validated)
            ? (bool) $validated['is_active']
            : ! ($user->is_active ?? true);

        if (! $nextActive) {
            if ($authUser && $user->id === $authUser->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You cannot deactivate your own superadmin account.',
                ], 422);
            }

            if ($user->userDetails?->role?->slug === 'superadmin' && $this->activeSuperadminCount() <= 1) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot deactivate the last active superadmin account.',
                ], 422);
            }
        }

        $user->is_active = $nextActive;
        $user->deactivated_at = $nextActive ? null : now();
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => $nextActive ? 'User account activated.' : 'User account deactivated.',
            'data' => $user->fresh()->load('userDetails.role'),
        ]);
    }

    public function assignRole(Request $request, User $user): JsonResponse
    {
        $authUser = ApiAccess::user($request);
        $user->loadMissing('userDetails.role');

        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'personnel_type' => ['nullable', 'string', 'max:100'],
        ]);

        $newRole = Role::findOrFail($validated['role_id']);

        if ($error = $this->validateRoleChange($authUser, $user, $newRole)) {
            return $error;
        }

        if (! $user->userDetails) {
            return response()->json([
                'status' => 'error',
                'message' => 'User profile details do not exist for this user.',
            ], 422);
        }

        DB::transaction(function () use ($user, $newRole, $validated) {
            $user->userDetails->update(['role_id' => $newRole->id]);
            $this->ensureRoleProfile($user, $newRole->slug, $validated['personnel_type'] ?? null);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'User role updated successfully.',
            'data' => $user->fresh()->load('userDetails.role'),
        ]);
    }

    private function validateRoleChange(?User $authUser, User $targetUser, Role $newRole): ?JsonResponse
    {
        $currentSlug = $targetUser->userDetails?->role?->slug;

        if ($currentSlug === 'superadmin' && $newRole->slug !== 'superadmin') {
            if ($authUser && $targetUser->id === $authUser->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You cannot remove your own superadmin role.',
                ], 422);
            }

            if ($targetUser->is_active !== false && $this->activeSuperadminCount() <= 1) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot demote the last active superadmin.',
                ], 422);
            }
        }

        return null;
    }

    private function activeSuperadminCount(): int
    {
        return User::where('is_active', true)
            ->whereHas('userDetails.role', fn ($q) => $q->where('slug', 'superadmin'))
            ->count();
    }

    private function ensureRoleProfile(User $user, string $roleSlug, ?string $personnelType = null): void
    {
        if ($roleSlug === 'student') {
            Learner::firstOrCreate(
                ['users_id' => $user->id],
                ['lrn' => $user->lrn]
            );
        } elseif ($roleSlug === 'guidance') {
            GuidancePersonnel::firstOrCreate(
                ['user_id' => $user->id],
                ['personnel_type' => $personnelType ?? 'Guidance Counselor']
            );
        }
    }
}
