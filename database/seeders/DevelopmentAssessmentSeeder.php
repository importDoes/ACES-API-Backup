<?php

namespace Database\Seeders;

use App\Models\AssessmentQuestion;
use App\Models\AssessmentOption;
use App\Models\Indicator;
use Illuminate\Database\Seeder;

class DevelopmentAssessmentSeeder extends Seeder
{
    public function run(): void
    {
        // Temporary options for development and API testing.
        $likertOptions = [
            ['option_text' => 'Strongly Agree', 'score_value' => 4],
            ['option_text' => 'Agree', 'score_value' => 3],
            ['option_text' => 'Disagree', 'score_value' => 2],
            ['option_text' => 'Strongly Disagree', 'score_value' => 1],
        ];

        $questions = [
            [
                'indicator_id' => 1,
                'question_text' => 'I enjoy performing practical and hands-on activities.',
            ],
            [
                'indicator_id' => 2,
                'question_text' => 'I enjoy investigating problems and finding answers through research.',
            ],
            [
                'indicator_id' => 3,
                'question_text' => 'I enjoy expressing my ideas through creative activities.',
            ],
            [
                'indicator_id' => 4,
                'question_text' => 'I enjoy helping, teaching, or supporting other people.',
            ],
            [
                'indicator_id' => 5,
                'question_text' => 'I enjoy taking leadership roles and organizing activities.',
            ],
            [
                'indicator_id' => 6,
                'question_text' => 'I enjoy organizing information and following systematic procedures.',
            ],
            [
                'indicator_id' => 7,
                'question_text' => 'I can perform tasks that involve technical tools, equipment, or digital technology.',
            ],
            [
                'indicator_id' => 8,
                'question_text' => 'I can communicate my thoughts and ideas clearly to other people.',
            ],
            [
                'indicator_id' => 9,
                'question_text' => 'I can analyze situations and find practical solutions to problems.',
            ],
            [
                'indicator_id' => 10,
                'question_text' => 'What is the highest educational level you have completed?',
                'options' => [
                    ['option_text' => 'Elementary Graduate', 'score_value' => 0],
                    ['option_text' => 'Junior High School Graduate', 'score_value' => 0],
                    ['option_text' => 'Senior High School Graduate', 'score_value' => 0],
                    ['option_text' => 'Technical-Vocational Certificate Holder', 'score_value' => 0],
                    ['option_text' => 'College Level or Graduate', 'score_value' => 0],
                    ['option_text' => 'Other', 'score_value' => 0],
                ],
            ],
            [
                'indicator_id' => 11,
                'question_text' => 'I have the foundational knowledge needed to pursue further education or training.',
            ],
            [
                'indicator_id' => 12,
                'question_text' => 'I have access to financial resources that can support my preferred career pathway.',
            ],
            [
                'indicator_id' => 13,
                'question_text' => 'I can access educational, training, or employment opportunities in my area.',
            ],
            [
                'indicator_id' => 14,
                'question_text' => 'I can balance my family responsibilities with education, training, or work.',
            ],
            [
                'indicator_id' => 15,
                'question_text' => 'Having a healthy balance between work and personal life is important to me.',
            ],
            [
                'indicator_id' => 16,
                'question_text' => 'Having stable and secure employment is important to me.',
            ],
            [
                'indicator_id' => 17,
                'question_text' => 'Potential income is an important factor in my career decisions.',
            ],
            [
                'indicator_id' => 18,
                'question_text' => 'I want to pursue a career that gives me a sense of personal fulfillment.',
            ],
            [
                'indicator_id' => 19,
                'question_text' => 'I understand the different career and educational opportunities available to me.',
            ],
            [
                'indicator_id' => 20,
                'question_text' => 'I have clear goals for what I want to achieve in my future career.',
            ],
            [
                'indicator_id' => 21,
                'question_text' => 'I feel confident about making decisions regarding my future career.',
            ],
        ];

        foreach ($questions as $index => $item) {
            $indicator = Indicator::findOrFail($item['indicator_id']);

            $question = AssessmentQuestion::updateOrCreate(
                ['indicators_id' => $indicator->id],
                [
                    'question_text' => $item['question_text'],
                    'question_type' => 'multiple_choice',
                    'is_required' => true,
                    'order_number' => $index + 1,
                    'is_active' => true,
                ]
            );

            $options = $item['options'] ?? $likertOptions;

            foreach ($options as $optionIndex => $option) {
                AssessmentOption::updateOrCreate(
                    [
                        'assessment_question_id' => $question->id,
                        'order_number' => $optionIndex + 1,
                    ],
                    [
                        'option_text' => $option['option_text'],
                        'score_value' => $option['score_value'],
                    ]
                );
            }
        }
    }
}
