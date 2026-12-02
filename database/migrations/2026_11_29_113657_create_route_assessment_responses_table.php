<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_assessment_responses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('route_assessment_session_id')
                ->constrained('route_assessment_sessions')
                ->cascadeOnDelete();

            $table->foreignId('route_assessment_question_id')
                ->constrained('route_assessment_questions')
                ->restrictOnDelete();

            $table->foreignId('route_assessment_option_id')
                ->nullable()
                ->constrained('route_assessment_options')
                ->nullOnDelete();

            // For future open-ended or numeric responses.
            $table->text('answer_text')->nullable();
            $table->decimal('numeric_answer', 8, 2)->nullable();

            $table->timestamps();

            $table->unique(
                ['route_assessment_session_id', 'route_assessment_question_id'],
                'route_session_question_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_assessment_responses');
    }
};