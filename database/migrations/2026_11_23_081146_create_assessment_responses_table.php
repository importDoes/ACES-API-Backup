<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('assessment_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_session_id')
                ->constrained('assessment_sessions')
                ->cascadeOnDelete();
            $table->foreignId('assessment_question_id')
                ->constrained('assessment_questions')
                ->restrictOnDelete();
            $table->foreignId('assessment_option_id')
                ->nullable()
                ->constrained('assessment_options')
                ->nullOnDelete();
            $table->text('answer_text')->nullable();
            $table->decimal('numeric_answer', 10, 2)->nullable();
            $table->timestamps();

            // Composite unique constraint with a shorter name
            $table->unique(
                ['assessment_session_id', 'assessment_question_id'],
                'asr_session_question_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_responses');
    }
};
