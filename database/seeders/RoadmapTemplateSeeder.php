<?php

namespace Database\Seeders;

use App\Models\RecommendationRoute;
use App\Models\RoadmapStep;
use App\Models\RoadmapTemplate;
use Illuminate\Database\Seeder;
use RuntimeException;

class RoadmapTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            'SKILLUP' => [
                'title' => 'SkillUp Path Roadmap',
                'description' => 'A guided roadmap for exploring technical-vocational training, developing practical competencies, and preparing for employment or self-employment.',
                'steps' => [
                    [
                        'title' => 'Explore Your Recommended Training Field',
                        'description' => 'Review your recommended technical-vocational field and explore training programs related to your interests and abilities.',
                        'stage' => 'Exploration',
                        'requirements' => 'Assessment result and personal interests.',
                    ],
                    [
                        'title' => 'Find a Suitable TESDA Program',
                        'description' => 'Research relevant TESDA qualifications, training centers, program duration, and entry requirements.',
                        'stage' => 'Research',
                        'requirements' => 'Available TESDA program information and training center details.',
                    ],
                    [
                        'title' => 'Prepare Your Enrollment Requirements',
                        'description' => 'Identify and prepare the documents and other requirements needed by your selected training center.',
                        'stage' => 'Preparation',
                        'requirements' => 'Training center enrollment requirements.',
                    ],
                    [
                        'title' => 'Complete Your Technical-Vocational Training',
                        'description' => 'Participate in training activities and develop the practical competencies required for your chosen qualification.',
                        'stage' => 'Training',
                        'requirements' => 'Enrollment and participation in the selected training program.',
                    ],
                    [
                        'title' => 'Prepare for Competency Assessment',
                        'description' => 'Review the competency standards and prepare for the applicable assessment or certification process.',
                        'stage' => 'Certification',
                        'requirements' => 'Completion of applicable training and assessment requirements.',
                    ],
                    [
                        'title' => 'Explore Employment Opportunities',
                        'description' => 'Use your acquired competencies to explore suitable jobs or prepare for self-employment opportunities.',
                        'stage' => 'Career Launch',
                        'requirements' => 'Relevant skills, credentials, and employment or business preparation.',
                    ],
                ],
            ],

            'CAREERPATH' => [
                'title' => 'CareerPath Roadmap',
                'description' => 'A guided roadmap for exploring occupational opportunities, developing relevant competencies, and preparing for employment or self-employment.',
                'steps' => [
                    [
                        'title' => 'Explore Your Recommended Career Field',
                        'description' => 'Understand your recommended occupational field and explore related occupations.',
                        'stage' => 'Exploration',
                        'requirements' => 'Assessment result and occupational field information.',
                    ],
                    [
                        'title' => 'Research Occupational Qualifications',
                        'description' => 'Review the qualifications, skills, responsibilities, and experience commonly required for related occupations.',
                        'stage' => 'Research',
                        'requirements' => 'Relevant occupational information and qualification references.',
                    ],
                    [
                        'title' => 'Identify and Develop Your Skills',
                        'description' => 'Compare your current abilities with occupational requirements and identify skills you need to improve.',
                        'stage' => 'Development',
                        'requirements' => 'Personal skills inventory and identified skill gaps.',
                    ],
                    [
                        'title' => 'Prepare Your Career Documents',
                        'description' => 'Prepare a resume, portfolio, or other documents relevant to your intended occupation.',
                        'stage' => 'Preparation',
                        'requirements' => 'Personal information, education, skills, and experience records.',
                    ],
                    [
                        'title' => 'Prepare for Employment or Self-Employment',
                        'description' => 'Explore job opportunities and application requirements, or prepare a practical plan for self-employment.',
                        'stage' => 'Career Launch',
                        'requirements' => 'Resume or portfolio, job information, or an initial self-employment plan.',
                    ],
                    [
                        'title' => 'Monitor Your Career Progress',
                        'description' => 'Track your progress, evaluate your readiness, and continue improving your skills based on your career goals.',
                        'stage' => 'Progress',
                        'requirements' => 'Personal career goals and progress records.',
                    ],
                ],
            ],
        ];

        foreach ($templates as $routeCode => $data) {
            $route = RecommendationRoute::where('code', $routeCode)
                ->where('is_active', true)
                ->first();

            if (!$route) {
                throw new RuntimeException(
                    "Active recommendation route {$routeCode} was not found."
                );
            }

            $template = RoadmapTemplate::updateOrCreate(
                ['recommendation_route_id' => $route->id],
                [
                    'career_pathway_id' => null,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'is_active' => true,
                ]
            );

            foreach ($data['steps'] as $index => $step) {
                RoadmapStep::updateOrCreate(
                    [
                        'roadmap_template_id' => $template->id,
                        'step_number' => $index + 1,
                    ],
                    $step
                );
            }
        }
    }
}
