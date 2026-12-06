<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RouteAssessmentQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $agreementOptions = [
            1 => 'Strongly Disagree',
            2 => 'Disagree',
            3 => 'Neutral',
            4 => 'Agree',
            5 => 'Strongly Agree',
        ];

        $experienceOptions = [
            1 => 'No Exposure',
            2 => 'Observed or Informal Exposure',
            3 => 'Occasional Participation',
            4 => 'Regular Participation or Related Training',
            5 => 'Extensive or Multiple Experiences',
        ];

        $questions = [
            // SKILLUP PATH
            [
                'route' => 'SKILLUP',
                'dimension' => 'INTEREST',
                'type' => 'agreement',
                'text' => 'I am interested in learning practical skills through hands-on technical or vocational training.',
            ],
            [
                'route' => 'SKILLUP',
                'dimension' => 'INTEREST',
                'type' => 'agreement',
                'text' => 'I prefer learning activities that involve practical tasks, demonstrations, and actual work applications.',
            ],
            [
                'route' => 'SKILLUP',
                'dimension' => 'SKILLS',
                'type' => 'agreement',
                'text' => 'I can perform or develop practical tasks that are relevant to a technical-vocational field.',
            ],
            [
                'route' => 'SKILLUP',
                'dimension' => 'SKILLS',
                'type' => 'agreement',
                'text' => 'I am willing and able to practice repeatedly to improve my technical or occupational skills.',
            ],
            [
                'route' => 'SKILLUP',
                'dimension' => 'EDUCATION',
                'type' => 'agreement',
                'text' => 'My current educational background provides a foundation for pursuing technical-vocational training.',
            ],
            [
                'route' => 'SKILLUP',
                'dimension' => 'EDUCATION',
                'type' => 'agreement',
                'text' => 'I am willing to complete any additional learning or educational preparation required for my chosen training program.',
            ],
            [
                'route' => 'SKILLUP',
                'dimension' => 'EXPERIENCE',
                'type' => 'experience',
                'text' => 'I have experience performing practical tasks related to a technical-vocational skill or trade.',
            ],
            [
                'route' => 'SKILLUP',
                'dimension' => 'EXPERIENCE',
                'type' => 'experience',
                'text' => 'I have participated in workshops, demonstrations, training, or activities involving hands-on skills.',
            ],
            [
                'route' => 'SKILLUP',
                'dimension' => 'READINESS',
                'type' => 'agreement',
                'text' => 'I have a clear idea of the technical or vocational skills I want to develop.',
            ],
            [
                'route' => 'SKILLUP',
                'dimension' => 'READINESS',
                'type' => 'agreement',
                'text' => 'I am prepared to dedicate time and effort to completing a technical-vocational training program.',
            ],

            // CAREERPATH
            [
                'route' => 'CAREERPATH',
                'dimension' => 'INTEREST',
                'type' => 'agreement',
                'text' => 'I am interested in pursuing work or self-employment opportunities related to my preferred occupational field.',
            ],
            [
                'route' => 'CAREERPATH',
                'dimension' => 'INTEREST',
                'type' => 'agreement',
                'text' => 'I prefer opportunities where I can apply my interests and abilities to actual work responsibilities.',
            ],
            [
                'route' => 'CAREERPATH',
                'dimension' => 'SKILLS',
                'type' => 'agreement',
                'text' => 'I can identify skills that I can apply to a job, occupation, or self-employment activity.',
            ],
            [
                'route' => 'CAREERPATH',
                'dimension' => 'SKILLS',
                'type' => 'agreement',
                'text' => 'I can communicate, cooperate, and solve problems in situations related to work or business activities.',
            ],
            [
                'route' => 'CAREERPATH',
                'dimension' => 'EDUCATION',
                'type' => 'agreement',
                'text' => 'My educational background provides a foundation for pursuing my preferred occupational opportunity.',
            ],
            [
                'route' => 'CAREERPATH',
                'dimension' => 'EDUCATION',
                'type' => 'agreement',
                'text' => 'I am willing to pursue additional education, training, or credentials when required by an occupation.',
            ],
            [
                'route' => 'CAREERPATH',
                'dimension' => 'EXPERIENCE',
                'type' => 'experience',
                'text' => 'I have experience performing tasks related to a job, occupation, or income-generating activity.',
            ],
            [
                'route' => 'CAREERPATH',
                'dimension' => 'EXPERIENCE',
                'type' => 'experience',
                'text' => 'I have participated in work immersion, employment, volunteering, business activities, or other relevant experiences.',
            ],
            [
                'route' => 'CAREERPATH',
                'dimension' => 'READINESS',
                'type' => 'agreement',
                'text' => 'I have identified an occupation, employment opportunity, or self-employment activity that I want to pursue.',
            ],
            [
                'route' => 'CAREERPATH',
                'dimension' => 'READINESS',
                'type' => 'agreement',
                'text' => 'I am prepared to take practical steps toward pursuing employment or developing a self-employment opportunity.',
            ],
        ];

        DB::transaction(function () use (
            $questions,
            $agreementOptions,
            $experienceOptions
        ) {
            foreach ($questions as $index => $question) {
                $route = DB::table('recommendation_routes')
                    ->where('code', $question['route'])
                    ->first();

                if (!$route) {
                    throw new \RuntimeException(
                        "Route {$question['route']} does not exist."
                    );
                }

                $identity = [
                    'recommendation_route_id' => $route->id,
                    'dimension_code' => $question['dimension'],
                    'question_text' => $question['text'],
                ];

                $now = now();

                $questionData = [
                    'response_type' => $question['type'],
                    'is_required' => true,
                    'order_number' => $index + 1,
                    'is_active' => true,
                    'updated_at' => $now,
                ];

                $existingQuestion = DB::table('route_assessment_questions')
                    ->where($identity)
                    ->first();

                if ($existingQuestion) {
                    // Update existing metadata without changing its ID
                    // or original creation timestamp.
                    DB::table('route_assessment_questions')
                        ->where('id', $existingQuestion->id)
                        ->update($questionData);

                    $questionId = $existingQuestion->id;
                } else {
                    // Insert only when the question does not exist.
                    $questionId = DB::table('route_assessment_questions')
                        ->insertGetId(array_merge(
                            $identity,
                            $questionData,
                            ['created_at' => $now]
                        ));
                }

                $options = $question['type'] === 'experience'
                    ? $experienceOptions
                    : $agreementOptions;

                foreach ($options as $score => $label) {
                    $optionIdentity = [
                        'route_assessment_question_id' => $questionId,
                        'score_value' => $score,
                    ];

                    $existingOption = DB::table('route_assessment_options')
                        ->where($optionIdentity)
                        ->first();

                    $optionData = [
                        'option_label' => $label,
                        'order_number' => $score,
                        'updated_at' => $now,
                    ];

                    if ($existingOption) {
                        // Preserve existing option ID and created_at.
                        DB::table('route_assessment_options')
                            ->where('id', $existingOption->id)
                            ->update($optionData);
                    } else {
                        DB::table('route_assessment_options')
                            ->insert(array_merge(
                                $optionIdentity,
                                $optionData,
                                ['created_at' => $now]
                            ));
                    }
                }
            }
        });
    }
}
