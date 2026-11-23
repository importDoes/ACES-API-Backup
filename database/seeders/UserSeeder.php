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
        $students = [
            [
                'lrn' => '123456789012',
                'email' => 'student1@gmail.com',
                'password_hash' => Hash::make('Password123!'),
            ],
            [
                'lrn' => '123456789013',
                'email' => 'student2@gmail.com',
                'password_hash' => Hash::make('Password123!'),
            ],
            [
                'lrn' => '123456789014',
                'email' => null,
                'password_hash' => Hash::make('Password123!'),
            ],
        ];

        foreach ($students as $student) {
            User::updateOrCreate(
                ['lrn' => $student['lrn']],
                $student
            );
        }
    }
}
