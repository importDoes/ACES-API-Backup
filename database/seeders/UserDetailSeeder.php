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
        $jc = User::where('lrn', '136471120417')->firstOrFail();
        $mig = User::where('lrn', '987654321098')->firstOrFail();
        $drew = User::where('lrn', '136498100028')->firstOrFail();
        $mark = User::where('lrn', '109323121079')->firstOrFail();

        $role = Role::where('slug', 'student')->firstOrFail();
        $admin = Role::where('slug', 'admin')->firstOrFail();
        $sup = Role::where('slug', 'superadmin')->firstOrFail();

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
                // 'parent_guardian_name' => 'Maria Dela Cruz',
                // 'guardian_contact_number' => '09181234567',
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
                // 'parent_guardian_name' => 'Pedro Santos',
                // 'guardian_contact_number' => '09381234567',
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
                // 'parent_guardian_name' => 'Ana Reyes',
                // 'guardian_contact_number' => '09581234567',
            ],

            // ADMIN USER DEETS
            [
                'user_id' => $jc->id,
                'role_id' => $sup->id,
                'name' => 'John Carlo O. Aguilar',
                'email' => 'johncarlo.aguilar104@example.com',
                'age' => '20',
                'gender' => 'Male',
                'address_id' => $address->id,
                'birthdate' => '2006-09-10',
                'contact_number' => '09953759906',
                // 'parent_guardian_name' => 'Test Parent',
                // 'guardian_contact_number' => '0918127853',
            ],

            [
                'user_id' => $mig->id,
                'role_id' => $sup->id,
                'name' => 'Juan Miguel B. Criss',
                'email' => 'juanmiguelb.criss27@gmail.com',
                'age' => '20',
                'gender' => 'Male',
                'address_id' => $address->id,
                'birthdate' => '2006-08-27',
                'contact_number' => '09662653581',
                // 'parent_guardian_name' => 'Juan',
                // 'guardian_contact_number' => '0915',
            ],

            [
                'user_id' => $drew->id,
                'role_id' => $sup->id,
                'name' => 'Drew Uriel Adriano',
                'email' => 'drewuriel20@gmail.com',
                'age' => '21',
                'gender' => 'Male',
                'address_id' => $address->id,
                'birthdate' => '2005-07-20',
                'contact_number' => '09675718028',
                // 'parent_guardian_name' => 'Myrna G Buita',
                // 'guardian_contact_number' => '09675718028',
            ],
            
            [
                'user_id' => $mark->id,
                'role_id' => $sup->id,
                'name' => 'Mark Justine Monticino',
                'email' => 'markjustine.monticino@gmail.com',
                'age' => '21',
                'gender' => 'Male',
                'address_id' => $address->id,
                'birthdate' => '2005-07-20',
                'contact_number' => '09675718028',
                // 'parent_guardian_name' => 'Psuedo Parent',
                // 'guardian_contact_number' => '099964546238',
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
