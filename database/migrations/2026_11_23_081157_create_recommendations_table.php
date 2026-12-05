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
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('career_pathway_id')
                ->constrained('career_pathways')
                ->restrictOnDelete();
            $table->unsignedInteger('rank');
            $table->decimal('compatibility_score', 8, 2);
            $table->text('explanation')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['evaluation_id', 'career_pathway_id']);
            $table->unique(['evaluation_id', 'rank']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};
