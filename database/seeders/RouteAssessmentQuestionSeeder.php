<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RouteAssessmentQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $riasecOptions = [
            0 => 'Strongly Dislike',
            1 => 'Dislike',
            2 => 'Unsure',
            3 => 'Like',
            4 => 'Strongly Like',
        ];

        $questions = [
            ['order' => 1, 'category' => 'R', 'text' => 'Build kitchen cabinets'],
            ['order' => 2, 'category' => 'I', 'text' => 'Develop a new medicine'],
            ['order' => 3, 'category' => 'A', 'text' => 'Write books or plays'],
            ['order' => 4, 'category' => 'S', 'text' => 'Help people with personal or emotional problems'],
            ['order' => 5, 'category' => 'E', 'text' => 'Manage a department within a large company'],
            ['order' => 6, 'category' => 'C', 'text' => 'Install software across computers on a large network'],
            ['order' => 7, 'category' => 'R', 'text' => 'Repair household appliances'],
            ['order' => 8, 'category' => 'I', 'text' => 'Study ways to reduce water pollution'],
            ['order' => 9, 'category' => 'A', 'text' => 'Compose or arrange music'],
            ['order' => 10, 'category' => 'S', 'text' => 'Give career guidance to people'],
            ['order' => 11, 'category' => 'E', 'text' => 'Start your own business'],
            ['order' => 12, 'category' => 'C', 'text' => 'Operate a calculator'],
            ['order' => 13, 'category' => 'R', 'text' => 'Assemble electronic parts'],
            ['order' => 14, 'category' => 'I', 'text' => 'Conduct chemical experiments'],
            ['order' => 15, 'category' => 'A', 'text' => 'Create special effects for movies'],
            ['order' => 16, 'category' => 'S', 'text' => 'Perform rehabilitation therapy'],
            ['order' => 17, 'category' => 'E', 'text' => 'Negotiate business contracts'],
            ['order' => 18, 'category' => 'C', 'text' => 'Keep shipping and receiving records'],
            ['order' => 19, 'category' => 'R', 'text' => 'Drive a truck to deliver packages to offices and homes'],
            ['order' => 20, 'category' => 'I', 'text' => 'Examine blood samples using a microscope'],
            ['order' => 21, 'category' => 'A', 'text' => 'Paint sets for plays'],
            ['order' => 22, 'category' => 'S', 'text' => 'Do volunteer work at a non-profit organization'],
            ['order' => 23, 'category' => 'E', 'text' => 'Market a new line of clothing'],
            ['order' => 24, 'category' => 'C', 'text' => 'Inventory supplies using a hand-held computer'],
            ['order' => 25, 'category' => 'R', 'text' => 'Test the quality of parts before shipment'],
            ['order' => 26, 'category' => 'I', 'text' => 'Develop a way to better predict the weather'],
            ['order' => 27, 'category' => 'A', 'text' => 'Write scripts for movies or television shows'],
            ['order' => 28, 'category' => 'S', 'text' => 'Teach a high-school class'],
            ['order' => 29, 'category' => 'E', 'text' => 'Sell merchandise at a department store'],
            ['order' => 30, 'category' => 'C', 'text' => 'Stamp, sort, and distribute mail for an organization'],
        ];

        $routeId = DB::table('recommendation_routes')
            ->where('is_active', true)
            ->orderBy('id')
            ->value('id');

        if (!$routeId) {
            throw new \RuntimeException(
                'No active recommendation route found. Run RecommendationRouteSeeder first.'
            );
        }

        // Preserve existing assessment history by deactivating legacy questions
        // instead of deleting them.
        DB::table('route_assessment_questions')->update(['is_active' => false]);

        $now = now();

        foreach ($questions as $q) {
            $existing = DB::table('route_assessment_questions')
                ->where('order_number', $q['order'])
                ->where('dimension_code', $q['category'])
                ->where('question_text', $q['text'])
                ->first();

            if ($existing) {
                $questionId = $existing->id;
                DB::table('route_assessment_questions')
                    ->where('id', $questionId)
                    ->update([
                        'recommendation_route_id' => $routeId,
                        'response_type' => 'agreement',
                        'is_required' => true,
                        'is_active' => true,
                        'updated_at' => $now,
                    ]);
            } else {
                $questionId = DB::table('route_assessment_questions')->insertGetId([
                    'recommendation_route_id' => $routeId,
                    'dimension_code' => $q['category'],
                    'question_text' => $q['text'],
                    'response_type' => 'agreement',
                    'is_required' => true,
                    'order_number' => $q['order'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach ($riasecOptions as $scoreValue => $label) {
                $existingOption = DB::table('route_assessment_options')
                    ->where('route_assessment_question_id', $questionId)
                    ->where('score_value', $scoreValue)
                    ->first();

                if ($existingOption) {
                    DB::table('route_assessment_options')
                        ->where('id', $existingOption->id)
                        ->update([
                            'option_label' => $label,
                            'order_number' => $scoreValue + 1,
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('route_assessment_options')->insert([
                        'route_assessment_question_id' => $questionId,
                        'option_label' => $label,
                        'score_value' => $scoreValue,
                        'order_number' => $scoreValue + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }
}
