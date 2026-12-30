<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('psoc_occupations', function (Blueprint $table) {
            $table->dropUnique(['unit_code']);
            $table->unsignedInteger('source_id')->nullable()->unique()->after('id');
            $table->index('unit_code');
        });
    }

    public function down(): void
    {
        Schema::table('psoc_occupations', function (Blueprint $table) {
            $table->dropIndex(['unit_code']);
            $table->dropUnique(['source_id']);
            $table->dropColumn('source_id');
            $table->unique('unit_code');
        });
    }
};
