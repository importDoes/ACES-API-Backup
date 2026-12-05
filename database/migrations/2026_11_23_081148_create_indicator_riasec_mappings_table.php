<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('option_riasec_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicators_id')
                ->constrained('indicators')
                ->cascadeOnDelete();
            $table->foreignId('riasec_type_id')
                ->constrained('riasec_types')
                ->cascadeOnDelete();
            $table->decimal('mapping_weight', 5, 2)->default(1);
            $table->timestamps();

            $table->unique(['indicators_id', 'riasec_type_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('option_riasec_mappings');
    }
};
