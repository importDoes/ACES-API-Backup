<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    // public function run(): void
    // {
    //     // User::factory(10)->create();

    //     User::factory()->create([
    //         'name' => 'Test User',
    //         'email' => 'test@example.com',
    //     ]);
    // }

    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            // StudentSeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,
            AddressSeeder::class,
            UserDetailSeeder::class,
            // RoleSeeder::class,
            // PermissionSeeder::class,
            PermissionRoleSeeder::class,
            RiasecTypesSeeder::class,
            CareerPathwaysSeeder::class,
        ]);
    }
}
