<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Learner;
use App\Models\Role;
use App\Models\Section;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class P1SectionAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $slug, string $lrn, string $email): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'description' => $slug]);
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
        $user = User::create(['lrn' => $lrn, 'password_hash' => Hash::make('Password123!')]);
        UserDetail::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'name' => ucfirst($slug) . ' ' . $lrn,
            'email' => $email,
            'age' => '20',
            'gender' => 'Male',
            'address_id' => $address->id,
            'birthdate' => '2005-01-01',
            'contact_number' => '09170000000',
        ]);
        if ($slug === 'student') {
            Learner::create(['users_id' => $user->id, 'lrn' => $user->lrn]);
        }
        return $user;
    }

    public function test_teacher_sees_only_own_advisory_section_and_admin_sees_all_sections(): void
    {
        $admin = $this->makeUser('admin', '400000000001', 'admin@aces.local');
        $teacherA = $this->makeUser('teacher', '300000000001', 'ta@aces.local');
        $teacherB = $this->makeUser('teacher', '300000000002', 'tb@aces.local');
        $student = $this->makeUser('student', '100000000001', 's1@aces.local');

        $secA = Section::create(['name' => 'Section A', 'adviser_user_id' => $teacherA->id]);
        Section::create(['name' => 'Section B', 'adviser_user_id' => $teacherB->id]);

        $resTeacher = $this->actingAs($teacherA, 'api')->getJson('/api/sections');
        $resTeacher->assertOk();
        $this->assertCount(1, $resTeacher->json('data'));
        $this->assertEquals($secA->id, $resTeacher->json('data.0.id'));

        $resAdmin = $this->actingAs($admin, 'api')->getJson('/api/sections');
        $resAdmin->assertOk();
        $this->assertCount(2, $resAdmin->json('data'));

        $this->actingAs($student, 'api')->getJson('/api/sections')->assertStatus(403);
    }
}
