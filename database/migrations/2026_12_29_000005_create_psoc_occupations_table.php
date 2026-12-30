<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('psoc_occupations', function (Blueprint $table) {
            $table->id();
            $table->string('unit_code', 10)->unique();
            $table->string('unit_title');
            $table->text('unit_desc')->nullable();

            $table->string('minor_code', 10)->index();
            $table->string('minor_title');
            $table->text('minor_desc')->nullable();

            $table->string('submajor_code', 10)->index();
            $table->string('submajor_title');
            $table->text('submajor_desc')->nullable();

            $table->string('major_code', 10)->index();
            $table->string('major_title');
            $table->text('major_desc')->nullable();

            $table->string('version', 10)->default('2012');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psoc_occupations');
    }
};
