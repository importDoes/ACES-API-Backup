<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleConsolidationMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_consolidates_legacy_roles_and_preserves_accounts_and_permissions(): void
    {
        $now = now();
        $address = Address::create([
            'address_number' => '1',
            'street' => 'Main St',
            'barangay' => 'Brgy 1',
            'district' => 'D1',
            'municipality' => 'Manila',
            'city' => 'Manila',
            'province' => 'Metro Manila',
            'zip_code' => '1000',
        ]);

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'description' => 'Admin']);
        $teacherRole = Role::firstOrCreate(['slug' => 'teacher'], ['name' => 'Teacher', 'description' => 'Teacher']);
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student', 'description' => 'Student']);
        $superadminRole = Role::firstOrCreate(['slug' => 'superadmin'], ['name' => 'Superadmin', 'description' => 'Superadmin']);

        $principalRole = Role::create(['slug' => 'principal', 'name' => 'Principal', 'description' => 'Principal']);
        $guidanceRole = Role::create(['slug' => 'guidance', 'name' => 'Guidance', 'description' => 'Guidance']);
        $alsRole = Role::create(['slug' => 'als_coordinator', 'name' => 'ALS Coordinator', 'description' => 'ALS']);

        $sharedPerm = Permission::create(['action' => 'view_students', 'description' => 'View students']);
        $legacyPerm = Permission::create(['action' => 'manage_guidance_notes', 'description' => 'Guidance notes']);

        DB::table('permission_roles')->insert([
            ['role_id' => $adminRole->id, 'permission_id' => $sharedPerm->id],
            ['role_id' => $principalRole->id, 'permission_id' => $sharedPerm->id],
            ['role_id' => $guidanceRole->id, 'permission_id' => $legacyPerm->id],
        ]);

        $makeUser = function (string $lrn, string $email, int $roleId, bool $active = true) use ($address) {
            $hash = Hash::make('SecretPass123!');
            $u = User::create(['lrn' => $lrn, 'password_hash' => $hash]);
            $u->is_active = $active;
            $u->save();

            UserDetail::create([
                'user_id' => $u->id,
                'role_id' => $roleId,
                'name' => "User {$lrn}",
                'email' => $email,
                'age' => '30',
                'gender' => 'Male',
                'address_id' => $address->id,
                'birthdate' => '1995-01-01',
                'contact_number' => '09170000000',
            ]);

            return [$u, $hash];
        };

        [$principalUser, $principalHash] = $makeUser('900000000001', 'principal@aces.local', $principalRole->id);
        [$guidanceUser, $guidanceHash] = $makeUser('900000000002', 'guidance@aces.local', $guidanceRole->id);
        [$alsUser, $alsHash] = $makeUser('900000000003', 'als@aces.local', $alsRole->id, false);
        [$teacherUser] = $makeUser('900000000004', 'teacher@aces.local', $teacherRole->id);
        [$studentUser] = $makeUser('900000000005', 'student@aces.local', $studentRole->id);
        [$superadminUser] = $makeUser('900000000006', 'super@aces.local', $superadminRole->id);

        $migration = require database_path('migrations/2026_12_29_000002_consolidate_roles_and_add_designation_to_user_details.php');
        $migration->up();

        // 1-3. Legacy roles consolidated to admin with expected designations
        $this->assertEquals($adminRole->id, $principalUser->userDetails->fresh()->role_id);
        $this->assertEquals('Principal', $principalUser->userDetails->fresh()->designation);

        $this->assertEquals($adminRole->id, $guidanceUser->userDetails->fresh()->role_id);
        $this->assertEquals('Guidance', $guidanceUser->userDetails->fresh()->designation);

        $this->assertEquals($adminRole->id, $alsUser->userDetails->fresh()->role_id);
        $this->assertEquals('SHS Coordinator', $alsUser->userDetails->fresh()->designation);

        // 4. Credentials and activation status preserved
        $this->assertEquals($principalHash, $principalUser->fresh()->password_hash);
        $this->assertEquals('guidance@aces.local', $guidanceUser->userDetails->fresh()->email);
        $this->assertFalse($alsUser->fresh()->is_active);

        // 5. Legacy permissions transferred without duplicates
        $this->assertEquals(1, DB::table('permission_roles')->where('role_id', $adminRole->id)->where('permission_id', $sharedPerm->id)->count());
        $this->assertEquals(1, DB::table('permission_roles')->where('role_id', $adminRole->id)->where('permission_id', $legacyPerm->id)->count());
        $this->assertEquals(0, DB::table('permission_roles')->whereIn('role_id', [$principalRole->id, $guidanceRole->id, $alsRole->id])->count());

        // 6. Obsolete role records removed
        $this->assertEquals(['admin', 'student', 'superadmin', 'teacher'], Role::pluck('slug')->sort()->values()->all());

        // 7. Canonical roles preserved
        $this->assertEquals($teacherRole->id, $teacherUser->userDetails->fresh()->role_id);
        $this->assertEquals($studentRole->id, $studentUser->userDetails->fresh()->role_id);
        $this->assertEquals($superadminRole->id, $superadminUser->userDetails->fresh()->role_id);
    }
}
