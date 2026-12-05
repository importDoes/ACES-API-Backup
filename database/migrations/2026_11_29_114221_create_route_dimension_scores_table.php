<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_dimension_scores', function (Blueprint $table) {
            $table->id();

            $table->foreignId('route_evaluation_id')
                ->constrained('route_evaluations')
                ->cascadeOnDelete();

            $table->foreignId('recommendation_route_id')
                ->constrained('recommendation_routes')
                ->restrictOnDelete();

            $table->string('dimension_code', 50);

            // Normalized dimension score: 0–100
            $table->decimal('raw_score', 5, 2);

            // Dimension weight: 0–100
            $table->decimal('weight', 5, 2);

            // Weighted contribution to the overall route score
            $table->decimal('weighted_score', 6, 2);

            $table->timestamps();

            $table->unique(
                ['route_evaluation_id', 'recommendation_route_id', 'dimension_code'],
                'route_eval_dimension_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_dimension_scores');
    }
};