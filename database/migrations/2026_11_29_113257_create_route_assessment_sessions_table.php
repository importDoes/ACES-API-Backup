<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_assessment_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('learner_id')
                ->constrained('learners')
                ->cascadeOnDelete();

            $table->string('status', 30)->default('in_progress');

            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(['learner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_assessment_sessions');
    }
};