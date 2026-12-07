<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roadmap_templates', function (Blueprint $table) {
            $table->foreignId('recommendation_route_id')
                ->nullable()
                ->after('career_pathway_id')
                ->constrained('recommendation_routes')
                ->cascadeOnDelete();

            $table->foreignId('career_pathway_id')
                ->nullable()
                ->change();
        });

        Schema::table('learner_roadmaps', function (Blueprint $table) {
            $table->foreignId('route_evaluation_id')
                ->nullable()
                ->unique()
                ->after('evaluation_id')
                ->constrained('route_evaluations')
                ->cascadeOnDelete();

            $table->foreignId('evaluation_id')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('learner_roadmaps', function (Blueprint $table) {
            $table->dropForeign(['route_evaluation_id']);
            $table->dropUnique(['route_evaluation_id']);
            $table->dropColumn('route_evaluation_id');
        });

        Schema::table('roadmap_templates', function (Blueprint $table) {
            $table->dropForeign(['recommendation_route_id']);
            $table->dropColumn('recommendation_route_id');
        });
    }
};
