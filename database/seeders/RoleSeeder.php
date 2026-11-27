<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'slug' => 'superadmin',
                'name' => 'Super Administrator',
                'description' => 'Has full access to all system features and configurations.',
            ],
            [
                'slug' => 'admin',
                'name' => 'Administrator',
                'description' => 'Manages system users, configurations, and records.',
            ],
            [
                'slug' => 'student',
                'name' => 'Student',
                'description' => 'Takes career assessments and views career recommendations and roadmaps.',
            ],
            [
                'slug' => 'teacher',
                'name' => 'Teacher',
                'description' => 'Supports learners and manages assigned academic information.',
            ],
            [
                'slug' => 'guidance',
                'name' => 'Guidance Personnel',
                'description' => 'Reviews and validates learner career recommendations.',
            ],
            [
                'slug' => 'als_coordinator',
                'name' => 'ALS Coordinator',
                'description' => 'Oversees ALS learner records and career guidance activities.',
            ],
            [
                'slug' => 'principal',
                'name' => 'Principal',
                'description' => 'Oversees system reports and institutional activities.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                $role
            );
        }
    }
}
