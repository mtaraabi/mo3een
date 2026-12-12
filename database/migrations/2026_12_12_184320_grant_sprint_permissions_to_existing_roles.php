<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Existing installs already have roles. Give them sprint permissions that match what they can do with projects:
 * roles that may view projects may view sprints; roles that may edit any project may manage sprints.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        $grant = function (string $projectAction, array $sprintActions) use ($now): void {
            $roleIds = DB::table('role_permissions')
                ->where('module', 'projects')
                ->where('action', $projectAction)
                ->pluck('role_id');

            foreach ($roleIds as $roleId) {
                foreach ($sprintActions as $action) {
                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $roleId,
                        'module' => 'sprints',
                        'action' => $action,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        };

        $grant('view', ['view']);
        $grant('update', ['view', 'create', 'update', 'delete']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('role_permissions')->where('module', 'sprints')->delete();
    }
};
