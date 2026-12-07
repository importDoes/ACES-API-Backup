<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class PermissionRoleSeeder extends Seeder
{
    public function run(): void
    {
        $rolePermissions = [
            'superadmin' => [
                'manage_users',
                'manage_roles',
                'manage_permissions',
                'manage_learners',
                'manage_academic_records',
                'manage_assessments',
                'take_assessment',
                'view_assessment_results',
                'manage_riasec_mappings',
                'manage_career_pathways',
                'manage_occupations',
                'view_recommendations',
                'review_recommendations',
                'manage_roadmaps',
                'view_roadmaps',
                'view_reports',
            ],

            'admin' => [
                'manage_users',
                'manage_learners',
                'manage_academic_records',
                'manage_assessments',
                'manage_riasec_mappings',
                'manage_career_pathways',
                'manage_occupations',
                'manage_roadmaps',
                'view_reports',
            ],

            'student' => [
                'take_assessment',
                'view_assessment_results',
                'view_recommendations',
                'view_roadmaps',
            ],

            'teacher' => [
                'manage_learners',
                'manage_academic_records',
            ],

            'guidance' => [
                'manage_learners',
                'view_assessment_results',
                'view_recommendations',
                'review_recommendations',
                'view_roadmaps',
                'view_reports',
            ],

            'als_coordinator' => [
                'manage_learners',
                'manage_academic_records',
                'view_assessment_results',
                'view_recommendations',
                'view_reports',
            ],

            'principal' => [
                'view_reports',
                'view_recommendations',
            ],
        ];

        foreach ($rolePermissions as $roleSlug => $actions) {
            $role = Role::where('slug', $roleSlug)->first();

            if (!$role) {
                continue;
            }

            $permissionIds = Permission::whereIn('action', $actions)
                ->pluck('id')
                ->toArray();

            $role->permissions()->sync($permissionIds);
        }
    }
}
