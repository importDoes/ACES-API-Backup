<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'lrn' => '123456789012',
                'email' => 'student1@gmail.com',
                'password_hash' => Hash::make('Password123!'),
            ],

            [
                'lrn' => '123456789013',
                'email' => 'student2@gmail.com',
                0.
                'password_hash' => Hash::make('Password123!'),
            ],

            [
                'lrn' => '123456789014',
                'email' => null,
                'password_hash' => Hash::make('Password123!'),
            ],

            [
                'lrn' => '136471120417',
                'email' => null,
                'password_hash' => Hash::make('My**name7410**jc963.'),
            ],

            [
                'lrn' => '987654321098',
                'email' => null,
                'password_hash' => Hash::make('Pup1234***'),
            ],

            [
                'lrn' => '136498100028',
                'email' => null,
                'password_hash' => Hash::make('Pup1234***'),
            ],

            [
                'lrn' => '109323121079',
                'email' => null,
                'password_hash' => Hash::make('Pup1234***'),
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['lrn' => $user['lrn']],
                $user
            );
        }
    }
}
