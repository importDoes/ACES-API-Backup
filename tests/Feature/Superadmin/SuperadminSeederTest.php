<?php

namespace Tests\Feature\Superadmin;

use App\Models\Address;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDetail;
use Database\Seeders\SuperadminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class SuperadminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_time_superadmin_creation(): void
    {
        $this->seed(SuperadminSeeder::class);

        $user = User::with('userDetails.role')
            ->where('lrn', SuperadminSeeder::DEFAULT_LRN)
            ->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->is_active);
        $this->assertEquals('superadmin', $user->userDetails?->role?->slug);
        $this->assertTrue(Hash::check('SuperAdminPass123!', $user->password_hash));
    }

    public function test_running_seeder_twice_does_not_change_existing_credentials_or_deactivation(): void
    {
        $this->seed(SuperadminSeeder::class);

        $user = User::where('lrn', SuperadminSeeder::DEFAULT_LRN)->firstOrFail();
        $customHash = Hash::make('CustomRotatedSecret!99');
        $user->password_hash = $customHash;
        $user->is_active = false;
        $user->deactivated_at = now();
        $user->save();

        $this->seed(SuperadminSeeder::class);

        $fresh = $user->fresh();
        $this->assertEquals($customHash, $fresh->password_hash);
        $this->assertFalse($fresh->is_active);
        $this->assertNotNull($fresh->deactivated_at);
    }

    public function test_existing_ordinary_account_with_reserved_lrn_throws_exception_and_is_not_promoted(): void
    {
        $studentRole = Role::firstOrCreate(
            ['slug' => 'student'],
            ['name' => 'Student', 'description' => 'Student role']
        );
        $address = Address::create([
            'address_number' => '1',
            'street' => 'Main',
            'barangay' => 'Brgy 1',
            'district' => 'D1',
            'municipality' => 'Manila',
            'city' => 'Manila',
            'province' => 'Metro Manila',
            'zip_code' => '1000',
        ]);
        $user = User::create([
            'lrn' => SuperadminSeeder::DEFAULT_LRN,
            'password_hash' => Hash::make('StudentPass123!'),
        ]);
        UserDetail::create([
            'user_id' => $user->id,
            'role_id' => $studentRole->id,
            'name' => 'Ordinary Student',
            'email' => 'student@aces.local',
            'age' => '18',
            'gender' => 'Female',
            'address_id' => $address->id,
            'birthdate' => '2008-01-01',
            'contact_number' => '09170000002',
        ]);

        try {
            $this->seed(SuperadminSeeder::class);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('non-superadmin', $e->getMessage());
        }

        $this->assertEquals('student', $user->fresh()->userDetails->role->slug);
    }

    public function test_production_without_seed_password_fails_safely(): void
    {
        $process = new Process(
            [PHP_BINARY, 'artisan', 'db:seed', '--class=SuperadminSeeder', '--force'],
            base_path(),
            [
                'APP_ENV' => 'production',
                'SUPERADMIN_SEED_PASSWORD' => '',
            ]
        );

        $process->run();

        $this->assertFalse($process->isSuccessful());
        $output = $process->getOutput() . $process->getErrorOutput();
        $this->assertStringContainsString('SUPERADMIN_SEED_PASSWORD must be set in production.', $output);
    }
}
