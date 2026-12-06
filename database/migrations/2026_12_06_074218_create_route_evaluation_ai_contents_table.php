<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_evaluation_ai_contents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('route_evaluation_id')
                ->unique()
                ->constrained('route_evaluations')
                ->cascadeOnDelete();

            $table->string('provider', 50);
            $table->string('model', 100);

            $table->string('generation_status', 30)->default('completed');

            $table->longText('explanation')->nullable();
            $table->json('roadmap_suggestions')->nullable();

            $table->timestamp('generated_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_evaluation_ai_contents');
    }
};
