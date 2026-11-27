<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['action' => 'manage_users', 'description' => 'Create, view, update, and delete user accounts.'],
            ['action' => 'manage_roles', 'description' => 'Manage system roles.'],
            ['action' => 'manage_permissions', 'description' => 'Manage system permissions.'],
            ['action' => 'manage_learners', 'description' => 'Manage ALS learner records.'],
            ['action' => 'manage_academic_records', 'description' => 'Manage learner academic records.'],
            ['action' => 'manage_assessments', 'description' => 'Manage assessment dimensions, indicators, questions, and options.'],
            ['action' => 'take_assessment', 'description' => 'Answer and submit career assessments.'],
            ['action' => 'view_assessment_results', 'description' => 'View assessment results and score breakdowns.'],
            ['action' => 'manage_riasec_mappings', 'description' => 'Manage RIASEC mappings and scoring configurations.'],
            ['action' => 'manage_career_pathways', 'description' => 'Manage career pathways and pathway criteria.'],
            ['action' => 'manage_occupations', 'description' => 'Manage occupational fields and occupations.'],
            ['action' => 'view_recommendations', 'description' => 'View career pathway recommendations.'],
            ['action' => 'review_recommendations', 'description' => 'Review and validate learner recommendations.'],
            ['action' => 'manage_roadmaps', 'description' => 'Manage roadmap templates and steps.'],
            ['action' => 'view_roadmaps', 'description' => 'View generated learner roadmaps.'],
            ['action' => 'view_reports', 'description' => 'View and generate system reports.'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['action' => $permission['action']],
                $permission
            );
        }
    }
}
