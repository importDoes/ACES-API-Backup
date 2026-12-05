<?php

namespace Database\Seeders;

use App\Models\Learner;
use App\Models\User;
use Illuminate\Database\Seeder;

class LearnerSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::whereIn('lrn', [
            '123456789012',
            '123456789013',
            '123456789014',
        ])->get();

        foreach ($users as $user) {
            Learner::updateOrCreate(
                ['users_id' => $user->id],
                ['lrn' => $user->lrn]
            );
        }
    }
}
