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
        Schema::create('pathway_criterias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_pathway_id')
                ->constrained('career_pathways')
                ->cascadeOnDelete();
            $table->foreignId('indicators_id')
                ->constrained('indicators')
                ->restrictOnDelete();
            $table->decimal('weight', 5, 2)->default(1);
            $table->decimal('minimum_score', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(['career_pathway_id', 'indicators_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pathway_criterias');
    }
};
