<?php

namespace Database\Seeders;

use App\Models\AssessmentDimension;
use Illuminate\Database\Seeder;

class AssessmentDimensionSeeder extends Seeder
{
    public function run(): void
    {
        $dimensions = [
            [
                'name' => 'RIASEC Vocational Interests',
                'description' => 'Evaluates the learner\'s vocational interests based on the six RIASEC categories.',
            ],
            [
                'name' => 'Skills and Abilities',
                'description' => 'Evaluates the learner\'s existing skills, abilities, and perceived competencies.',
            ],
            [
                'name' => 'Academic Background',
                'description' => 'Considers the learner\'s educational attainment and academic qualifications.',
            ],
            [
                'name' => 'Personal Circumstances',
                'description' => 'Considers personal circumstances and practical factors that may influence career pathway decisions.',
            ],
            [
                'name' => 'Career Values',
                'description' => 'Evaluates the learner\'s priorities, preferences, and values when choosing a career pathway.',
            ],
            [
                'name' => 'Career Decision Readiness',
                'description' => 'Evaluates the learner\'s preparedness and confidence in making career-related decisions.',
            ],
        ];

        foreach ($dimensions as $dimension) {
            AssessmentDimension::updateOrCreate(
                ['name' => $dimension['name']],
                $dimension
            );
        }
    }
}
