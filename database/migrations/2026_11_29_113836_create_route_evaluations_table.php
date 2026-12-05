<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_evaluations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('route_assessment_session_id')
                ->unique()
                ->constrained('route_assessment_sessions')
                ->cascadeOnDelete();

            $table->decimal('skillup_score', 5, 2)->nullable();
            $table->decimal('careerpath_score', 5, 2)->nullable();

            $table->foreignId('recommended_route_id')
                ->nullable()
                ->constrained('recommendation_routes')
                ->nullOnDelete();

            $table->string('evaluation_status', 40)->default('pending');

            $table->decimal('score_difference', 5, 2)->nullable();

            $table->text('explanation')->nullable();

            $table->timestamp('evaluated_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_evaluations');
    }
};