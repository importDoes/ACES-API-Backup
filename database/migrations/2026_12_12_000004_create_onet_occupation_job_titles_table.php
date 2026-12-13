<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onet_occupation_job_titles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onet_occupation_id')
                ->constrained('onet_occupations')
                ->cascadeOnDelete();
            $table->string('job_title');
            $table->string('short_title')->nullable();
            $table->timestamps();

            $table->index('onet_occupation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onet_occupation_job_titles');
    }
};
