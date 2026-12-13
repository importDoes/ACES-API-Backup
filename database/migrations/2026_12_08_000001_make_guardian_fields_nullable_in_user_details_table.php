<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_details', function (Blueprint $table) {
            $table->string('parent_guardian_name')->nullable()->change();
            $table->string('guardian_contact_number', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('user_details', function (Blueprint $table) {
            $table->string('parent_guardian_name')->nullable(false)->change();
            $table->string('guardian_contact_number', 20)->nullable(false)->change();
        });
    }
};
