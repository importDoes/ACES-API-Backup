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
        Schema::create('learner_indicator_scores', function (Blueprint $table) {
            $table->id();

            $table->foreignId('assessment_session_id')
                ->constrained('assessment_sessions')
                ->cascadeOnDelete();

            $table->foreignId('indicators_id')
                ->constrained('indicators')
                ->restrictOnDelete();

            $table->decimal('raw_score', 10, 2)->default(0);
            $table->decimal('weighted_score', 10, 2)->default(0);

            $table->timestamps();

            $table->unique(
                ['assessment_session_id', 'indicators_id'],
                'lis_session_indicator_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learner_indicator_scores');
    }
};
