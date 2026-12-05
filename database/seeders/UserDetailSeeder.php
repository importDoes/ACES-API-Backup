<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Database\Seeder;

class UserDetailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $juan = User::where('lrn', '123456789012')->firstOrFail();
        $maria = User::where('lrn', '123456789013')->firstOrFail();
        $jose = User::where('lrn', '123456789014')->firstOrFail();

        $role = Role::where('slug', 'student')->firstOrFail();

        $address = Address::firstOrFail();

        $userDetails = [
            [
                'user_id' => $juan->id,
                'role_id' => $role->id,
                'name' => 'Juan Dela Cruz',
                'email' => 'juan.delacruz@example.com',
                'age' => '18',
                'gender' => 'Male',
                'address_id' => $address->id,
                'birthdate' => '2005-05-15',
                'contact_number' => '09171234567',
                'parent_guardian_name' => 'Maria Dela Cruz',
                'guardian_contact_number' => '09181234567',
            ],
            [
                'user_id' => $maria->id,
                'role_id' => $role->id,
                'name' => 'Maria Santos',
                'email' => 'maria.santos@example.com',
                'age' => '16',
                'gender' => 'Female',
                'address_id' => $address->id,
                'birthdate' => '2006-08-20',
                'contact_number' => '09271234567',
                'parent_guardian_name' => 'Pedro Santos',
                'guardian_contact_number' => '09381234567',
            ],
            [
                'user_id' => $jose->id,
                'role_id' => $role->id,
                'name' => 'Jose Reyes',
                'email' => 'jose.reyes@example.com',
                'age' => '29',
                'gender' => 'Male',
                'address_id' => $address->id,
                'birthdate' => '2004-11-10',
                'contact_number' => '09471234567',
                'parent_guardian_name' => 'Ana Reyes',
                'guardian_contact_number' => '09581234567',
            ],
        ];

        foreach ($userDetails as $details) {
            UserDetail::updateOrCreate(
                ['user_id' => $details['user_id']],
                $details
            );
        }
    }
}
