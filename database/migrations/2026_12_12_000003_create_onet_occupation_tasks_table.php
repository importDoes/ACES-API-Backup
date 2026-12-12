<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onet_occupation_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onet_occupation_id')
                ->constrained('onet_occupations')
                ->cascadeOnDelete();
            $table->unsignedInteger('task_id');
            $table->text('task');
            $table->string('task_type', 30)->nullable();
            $table->timestamps();

            $table->unique(
                ['onet_occupation_id', 'task_id'],
                'onet_occ_task_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onet_occupation_tasks');
    }
};
