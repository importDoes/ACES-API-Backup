<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('route_evaluations', function (Blueprint $table) {
            $table->string('riasec_profile', 10)
                ->nullable()
                ->after('evaluation_status');
        });
    }

    public function down(): void
    {
        Schema::table('route_evaluations', function (Blueprint $table) {
            $table->dropColumn('riasec_profile');
        });
    }
};
