<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Seed a local administrator account for staff-only testing.
     */
    public function run(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $address = Address::firstOrFail();

        $password = env('ADMIN_SEED_PASSWORD');
        if (!$password) {
            if (app()->isProduction()) {
                throw new \RuntimeException('ADMIN_SEED_PASSWORD must be set in production.');
            }
            $password = 'AdminPass123!';
        }

        $adminUser = User::updateOrCreate(
            ['lrn' => '999999999999'],
            [
                'lrn' => '999999999999',
                'password_hash' => Hash::make($password),
            ]
        );

        UserDetail::updateOrCreate(
            ['user_id' => $adminUser->id],
            [
                'user_id' => $adminUser->id,
                'role_id' => $adminRole->id,
                'name' => 'System Administrator',
                'email' => 'admin@aces.local',
                'age' => '30',
                'gender' => 'Male',
                'address_id' => $address->id,
                'birthdate' => '1996-01-01',
                'contact_number' => '09170000000',
                'parent_guardian_name' => 'N/A',
                'guardian_contact_number' => '09170000000',
            ]
        );
    }
}
