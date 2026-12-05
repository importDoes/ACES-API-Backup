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
        Schema::create('option_riasec_indicator_scores', function (Blueprint $table) {
            $table->id();

            $table->foreignId('assessment_option_id')
                ->constrained('assessment_options')
                ->cascadeOnDelete();

            $table->foreignId('indicator_id')
                ->constrained('indicators')
                ->cascadeOnDelete();

            $table->decimal('score', 8, 2)->default(0);
            $table->timestamps();

            // Shortened composite unique constraint name
            $table->unique(
                ['assessment_option_id', 'indicator_id'],
                'oris_option_indicator_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('option_riasec_indicator_scores');
    }
};
