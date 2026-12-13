<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onet_occupations', function (Blueprint $table) {
            $table->id();
            $table->string('onet_soc_code', 20)->unique();
            $table->string('title');
            $table->text('description')->nullable();

            $table->decimal('riasec_r', 5, 2)->nullable();
            $table->decimal('riasec_i', 5, 2)->nullable();
            $table->decimal('riasec_a', 5, 2)->nullable();
            $table->decimal('riasec_s', 5, 2)->nullable();
            $table->decimal('riasec_e', 5, 2)->nullable();
            $table->decimal('riasec_c', 5, 2)->nullable();

            $table->unsignedTinyInteger('first_high_point')->nullable();
            $table->unsignedTinyInteger('second_high_point')->nullable();
            $table->unsignedTinyInteger('third_high_point')->nullable();

            $table->boolean('is_riasec_eligible')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onet_occupations');
    }
};
