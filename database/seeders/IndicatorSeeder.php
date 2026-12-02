<?php

namespace Database\Seeders;

use App\Models\AssessmentDimension;
use App\Models\Indicator;
use Illuminate\Database\Seeder;

class IndicatorSeeder extends Seeder
{
    public function run(): void
    {
        $indicators = [
            'RIASEC Vocational Interests' => [
                [
                    'name' => 'Realistic',
                    'description' => 'Interest in practical, hands-on activities and working with tools, equipment, or physical tasks.',
                ],
                [
                    'name' => 'Investigative',
                    'description' => 'Interest in analyzing information, researching, and solving complex problems.',
                ],
                [
                    'name' => 'Artistic',
                    'description' => 'Interest in creative expression, design, and activities involving imagination.',
                ],
                [
                    'name' => 'Social',
                    'description' => 'Interest in helping, teaching, guiding, and working with other people.',
                ],
                [
                    'name' => 'Enterprising',
                    'description' => 'Interest in leadership, persuasion, business activities, and taking initiative.',
                ],
                [
                    'name' => 'Conventional',
                    'description' => 'Interest in organizing information, following procedures, and performing structured tasks.',
                ],
            ],

            'Skills and Abilities' => [
                [
                    'name' => 'Technical Skills',
                    'description' => 'Practical and technical competencies relevant to different career pathways.',
                ],
                [
                    'name' => 'Communication Skills',
                    'description' => 'Ability to communicate ideas and information effectively.',
                ],
                [
                    'name' => 'Problem-Solving Skills',
                    'description' => 'Ability to analyze situations and develop solutions to problems.',
                ],
            ],

            'Academic Background' => [
                [
                    'name' => 'Highest Educational Attainment',
                    'description' => 'The highest educational level completed by the learner.',
                ],
                [
                    'name' => 'Academic Preparation',
                    'description' => 'The learner\'s previous educational experiences and preparation for further learning or training.',
                ],
            ],

            'Personal Circumstances' => [
                [
                    'name' => 'Financial Considerations',
                    'description' => 'Financial resources and limitations that may affect pathway choices.',
                ],
                [
                    'name' => 'Accessibility',
                    'description' => 'Accessibility of educational institutions, training opportunities, and employment options.',
                ],
                [
                    'name' => 'Family Responsibilities',
                    'description' => 'Family obligations and responsibilities that may influence career decisions.',
                ],
            ],

            'Career Values' => [
                [
                    'name' => 'Work-Life Balance',
                    'description' => 'Importance placed on balancing work, personal life, and other responsibilities.',
                ],
                [
                    'name' => 'Job Security',
                    'description' => 'Preference for stable and secure employment opportunities.',
                ],
                [
                    'name' => 'Income Expectations',
                    'description' => 'Importance placed on earning potential and financial stability.',
                ],
                [
                    'name' => 'Personal Fulfillment',
                    'description' => 'Importance placed on meaningful work, satisfaction, and personal growth.',
                ],
            ],

            'Career Decision Readiness' => [
                [
                    'name' => 'Career Awareness',
                    'description' => 'Understanding of available career pathways and their requirements.',
                ],
                [
                    'name' => 'Goal Clarity',
                    'description' => 'Clarity of the learner\'s educational, training, or career goals.',
                ],
                [
                    'name' => 'Decision Confidence',
                    'description' => 'Confidence in evaluating options and making career-related decisions.',
                ],
            ],
        ];

        foreach ($indicators as $dimensionName => $items) {
            $dimension = AssessmentDimension::where('name', $dimensionName)
                ->firstOrFail();

            foreach ($items as $item) {
                Indicator::updateOrCreate(
                    [
                        'assessment_dimension_id' => $dimension->id,
                        'name' => $item['name'],
                    ],
                    [
                        'description' => $item['description'],
                    ]
                );
            }
        }
    }
}
