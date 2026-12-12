<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('route_evaluations', function (Blueprint $table) {
            $table->string('selected_onet_soc_code', 20)
                ->nullable()
                ->after('riasec_profile');
        });
    }

    public function down(): void
    {
        Schema::table('route_evaluations', function (Blueprint $table) {
            $table->dropColumn('selected_onet_soc_code');
        });
    }
};
