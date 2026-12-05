<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_recommendations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('route_evaluation_id')
                ->constrained('route_evaluations')
                ->cascadeOnDelete();

            $table->foreignId('recommendation_route_id')
                ->constrained('recommendation_routes')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('rank');
            $table->decimal('compatibility_score', 5, 2);

            $table->text('explanation')->nullable();

            $table->boolean('is_primary')->default(false);

            $table->timestamps();

            $table->unique(
                ['route_evaluation_id', 'recommendation_route_id'],
                'route_eval_recommendation_unique'
            );

            $table->unique(
                ['route_evaluation_id', 'rank'],
                'route_eval_rank_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_recommendations');
    }
};