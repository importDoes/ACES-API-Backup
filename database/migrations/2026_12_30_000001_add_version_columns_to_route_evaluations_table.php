<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('route_evaluations', function (Blueprint $table) {
            $table->string('instrument_version', 50)->nullable()->after('riasec_profile');
            $table->string('scoring_version', 50)->nullable()->after('instrument_version');
        });
    }

    public function down(): void
    {
        Schema::table('route_evaluations', function (Blueprint $table) {
            $table->dropColumn(['instrument_version', 'scoring_version']);
        });
    }
};
