<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('user_details', 'designation')) {
            Schema::table('user_details', function (Blueprint $table) {
                $table->string('designation', 100)->nullable()->after('role_id');
            });
        }

        $now = now();

        $adminRoleId = DB::table('roles')->where('slug', 'admin')->value('id');
        if (! $adminRoleId) {
            $adminRoleId = DB::table('roles')->insertGetId([
                'slug' => 'admin',
                'name' => 'Administrator',
                'description' => 'School administrator',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $legacyMap = [
            'als_coordinator' => 'SHS Coordinator',
            'principal' => 'Principal',
            'guidance' => 'Guidance',
        ];

        foreach ($legacyMap as $slug => $defaultDesignation) {
            $legacyRoleId = DB::table('roles')->where('slug', $slug)->value('id');
            if (! $legacyRoleId) {
                continue;
            }

            // Preserve designation for existing users before reassigning to admin.
            if ($slug === 'als_coordinator') {
                DB::table('user_details')
                    ->where('role_id', $legacyRoleId)
                    ->update([
                        'designation' => $defaultDesignation,
                        'role_id' => $adminRoleId,
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('user_details')
                    ->where('role_id', $legacyRoleId)
                    ->whereNull('designation')
                    ->update(['designation' => $defaultDesignation]);

                DB::table('user_details')
                    ->where('role_id', $legacyRoleId)
                    ->update([
                        'role_id' => $adminRoleId,
                        'updated_at' => $now,
                    ]);
            }

            // Merge permissions from legacy role into admin without duplicating.
            if (Schema::hasTable('permission_roles')) {
                $permIds = DB::table('permission_roles')
                    ->where('role_id', $legacyRoleId)
                    ->pluck('permission_id');

                foreach ($permIds as $permId) {
                    $exists = DB::table('permission_roles')
                        ->where('role_id', $adminRoleId)
                        ->where('permission_id', $permId)
                        ->exists();

                    if (! $exists) {
                        DB::table('permission_roles')->insert([
                            'role_id' => $adminRoleId,
                            'permission_id' => $permId,
                        ]);
                    }
                }

                DB::table('permission_roles')->where('role_id', $legacyRoleId)->delete();
            }

            DB::table('roles')->where('id', $legacyRoleId)->delete();
        }
    }

    public function down(): void
    {
        // Note: Role consolidation (principal/guidance/als_coordinator -> admin)
        // is irreversible without a database backup.
        if (Schema::hasColumn('user_details', 'designation')) {
            Schema::table('user_details', function (Blueprint $table) {
                $table->dropColumn('designation');
            });
        }
    }
};
