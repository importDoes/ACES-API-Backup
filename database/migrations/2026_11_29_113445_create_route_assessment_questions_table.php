<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_assessment_questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('recommendation_route_id')
                ->constrained('recommendation_routes')
                ->cascadeOnDelete();

            $table->string('dimension_code', 50);
            $table->text('question_text');

            // agreement or experience
            $table->string('response_type', 30)->default('agreement');

            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('order_number')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(
                ['recommendation_route_id', 'dimension_code'],
                'route_questions_route_dimension_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_assessment_questions');
    }
};