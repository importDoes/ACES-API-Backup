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
        Schema::create('evaluation_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('indicators_id')
                ->constrained('indicators')
                ->restrictOnDelete();
            $table->decimal('raw_score', 10, 2)->default(0);
            $table->decimal('weighted_score', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['evaluation_id', 'indicators_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_scores');
    }
};
