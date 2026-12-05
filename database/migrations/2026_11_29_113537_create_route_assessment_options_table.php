<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_assessment_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('route_assessment_question_id')
                ->constrained('route_assessment_questions')
                ->cascadeOnDelete();

            $table->string('option_label', 150);
            $table->unsignedTinyInteger('score_value');

            $table->unsignedInteger('order_number')->default(0);

            $table->timestamps();

            $table->unique(
                ['route_assessment_question_id', 'score_value'],
                'route_question_score_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_assessment_options');
    }
};