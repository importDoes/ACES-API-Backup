<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class SuperadminSeeder extends Seeder
{
    public const DEFAULT_LRN = '999999999998';

    public const DEFAULT_EMAIL = 'superadmin@aces.local';

    /**
     * Seed an idempotent local superadmin account.
     * Override password via SUPERADMIN_SEED_PASSWORD in .env.
     */
    public function run(): void
    {
        $password = env('SUPERADMIN_SEED_PASSWORD');
        if (! $password) {
            if (app()->isProduction()) {
                throw new RuntimeException('SUPERADMIN_SEED_PASSWORD must be set in production.');
            }
            $password = 'SuperAdminPass123!';
        }

        DB::transaction(function () use ($password) {
            $superadminRole = Role::firstOrCreate(
                ['slug' => 'superadmin'],
                [
                    'name' => 'Super Administrator',
                    'description' => 'Has full access to all system features and configurations.',
                ]
            );

            $allPermissionIds = Permission::pluck('id')->all();
            if (! empty($allPermissionIds)) {
                $superadminRole->permissions()->syncWithoutDetaching($allPermissionIds);
            }

            $existingUser = User::with('userDetails.role')
                ->where('lrn', self::DEFAULT_LRN)
                ->first();

            if ($existingUser) {
                if ($existingUser->userDetails?->role?->slug !== 'superadmin') {
                    throw new RuntimeException(
                        'Reserved superadmin LRN already belongs to a non-superadmin account.'
                    );
                }

                return;
            }

            $address = Address::firstOrCreate(
                [
                    'address_number' => '123',
                    'street' => 'Sample Street',
                    'barangay' => 'Barangay 1',
                    'district' => 'District 1',
                    'municipality' => 'Sample Municipality',
                    'city' => 'Manila',
                    'province' => 'Metro Manila',
                    'zip_code' => '1000',
                ]
            );

            $superadminUser = User::create([
                'lrn' => self::DEFAULT_LRN,
                'password_hash' => Hash::make($password),
            ]);

            $superadminUser->email = self::DEFAULT_EMAIL;
            $superadminUser->is_active = true;
            $superadminUser->deactivated_at = null;
            $superadminUser->save();

            UserDetail::create([
                'user_id' => $superadminUser->id,
                'role_id' => $superadminRole->id,
                'name' => 'System Superadmin',
                'email' => self::DEFAULT_EMAIL,
                'age' => '32',
                'gender' => 'Male',
                'address_id' => $address->id,
                'birthdate' => '1994-01-01',
                'contact_number' => '09170000001',
                'parent_guardian_name' => null,
                'guardian_contact_number' => null,
            ]);
        });
    }
}
