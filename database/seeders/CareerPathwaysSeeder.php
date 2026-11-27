<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CareerPathway;
use App\Models\CareerPathways;

class CareerPathwaysSeeder extends Seeder
{
    public function run(): void
    {
        $pathways = [
            [
                'code' => 'SHS',
                'name' => 'Senior High School Education',
                'description' => 'Continue formal education through Senior High School to develop academic knowledge and prepare for further education or employment.',
                'is_active' => true,
            ],
            [
                'code' => 'TVET',
                'name' => 'Technical-Vocational Training',
                'description' => 'Pursue technical-vocational education and training to develop practical competencies and industry-relevant qualifications.',
                'is_active' => true,
            ],
            [
                'code' => 'EMP',
                'name' => 'Employment',
                'description' => 'Enter the workforce and pursue available employment opportunities aligned with the learner’s interests and competencies.',
                'is_active' => true,
            ],
            [
                'code' => 'ENT',
                'name' => 'Entrepreneurship',
                'description' => 'Establish or manage a business or income-generating activity using entrepreneurial skills and available resources.',
                'is_active' => true,
            ],
        ];

        foreach ($pathways as $pathway) {
            CareerPathways::updateOrCreate(
                ['code' => $pathway['code']],
                $pathway
            );
        }
    }
}
