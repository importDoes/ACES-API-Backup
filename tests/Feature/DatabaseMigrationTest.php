<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_aces_database_tables_are_created(): void
    {
        $tables = [
            'users',
            'user_details',
            'roles',
            'addresses',
            'learners',
            'assessment_sessions',
            'evaluations',
            'career_pathways',
            'roadmap_templates',
            'roadmap_steps',
            'learner_roadmaps',
            'learner_roadmap_steps',
            'learner_reports',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "The {$table} table should exist."
            );
        }
    }
}
