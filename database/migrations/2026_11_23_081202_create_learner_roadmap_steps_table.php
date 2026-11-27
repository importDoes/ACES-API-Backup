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
        Schema::create('learner_roadmap_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learner_roadmap_id')
                ->constrained('learner_roadmaps')
                ->cascadeOnDelete();
            $table->foreignId('roadmap_step_id')
                ->nullable()
                ->constrained('roadmap_steps')
                ->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('step_number');
            $table->string('status')->default('pending');
            $table->date('target_date')->nullable();
            $table->date('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['learner_roadmap_id', 'step_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learner_roadmap_steps');
    }
};
