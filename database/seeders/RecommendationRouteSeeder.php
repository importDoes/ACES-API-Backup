<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RecommendationRouteSeeder extends Seeder
{
    public function run(): void
    {
        $routes = [
            [
                'code' => 'SKILLUP',
                'name' => 'SkillUp Path',
                'description' => 'A pathway focused on technical-vocational skills development, training, and competency building.',
                'is_active' => true,
            ],
            [
                'code' => 'CAREERPATH',
                'name' => 'CareerPath',
                'description' => 'A pathway focused on occupational opportunities, wage employment, and self-employment.',
                'is_active' => true,
            ],
        ];

        foreach ($routes as $route) {
            DB::table('recommendation_routes')->updateOrInsert(
                ['code' => $route['code']],
                array_merge($route, [
                    'updated_at' => now(),
                    'created_at' => now(),
                ])
            );
        }
    }
}