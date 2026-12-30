<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learner_roadmaps', function (Blueprint $table) {
            $table->string('selected_onet_soc_code', 20)->nullable()->index()->after('route_evaluation_id');
            $table->dropUnique(['route_evaluation_id']);
            $table->index('route_evaluation_id');
            $table->unique(['route_evaluation_id', 'selected_onet_soc_code'], 'learner_roadmaps_eval_occ_unique');
        });
    }

    public function down(): void
    {
        Schema::table('learner_roadmaps', function (Blueprint $table) {
            $table->dropUnique('learner_roadmaps_eval_occ_unique');
            $table->dropIndex(['route_evaluation_id']);
            $table->unique('route_evaluation_id');
            $table->dropIndex(['selected_onet_soc_code']);
            $table->dropColumn('selected_onet_soc_code');
        });
    }
};
