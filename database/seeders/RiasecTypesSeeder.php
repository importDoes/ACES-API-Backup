<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RiasecTypes;

class RiasecTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'code' => 'R',
                'name' => 'Realistic',
                'description' => 'Prefers practical, hands-on activities involving tools, machines, equipment, and physical tasks.',
            ],
            [
                'code' => 'I',
                'name' => 'Investigative',
                'description' => 'Prefers analytical, scientific, research-oriented, and problem-solving activities.',
            ],
            [
                'code' => 'A',
                'name' => 'Artistic',
                'description' => 'Prefers creative, expressive, imaginative, and design-oriented activities.',
            ],
            [
                'code' => 'S',
                'name' => 'Social',
                'description' => 'Prefers helping, teaching, assisting, caring for, and working with other people.',
            ],
            [
                'code' => 'E',
                'name' => 'Enterprising',
                'description' => 'Prefers leadership, persuasion, business, management, and entrepreneurial activities.',
            ],
            [
                'code' => 'C',
                'name' => 'Conventional',
                'description' => 'Prefers organized, structured, administrative, numerical, and detail-oriented activities.',
            ],
        ];

        foreach ($types as $type) {
            RiasecTypes::updateOrCreate(
                ['code' => $type['code']],
                $type
            );
        }
    }
}
