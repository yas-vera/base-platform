<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {

        $workspaceRoot = DB::table('workspaces')->where('slug', 'superadmin-root')->first();

        if (!$workspaceRoot) {
            $this->command->error('One or more required workspaces not found. Ensure WorkspaceSeeder ran correctly.');
            return;
        }

        $commonPermissionNames = [
            'view users',
            'create users',
            'edit users',
            'delete users',
            'assign roles',
            'assign permissions',
            'view roles',
            'create roles',
            'edit roles',
            'delete roles',
            'view permissions',
            'create permissions',
            'edit permissions',
            'delete permissions'
        ];

        $specificPermissionsNames = [
            'view own applications',
            'upload user data'
            
        ];

        $superadminExclusivePermissions = [
            'view workspaces',
            'create workspaces',
            'edit workspaces',
            'delete workspaces',
        ];

        $allPermissionsForStandardWorkspaces = array_merge(
            $commonPermissionNames,
            $specificPermissionsNames
        );

        $superadminPermissions = array_merge(
            $allPermissionsForStandardWorkspaces,
            $superadminExclusivePermissions
        );

        // Superadmin Root
        $this->command->info("Creando permisos para Superadmin Workspace (WS ID: {$workspaceRoot->id}).");
        foreach ($superadminPermissions as $name) {
            Permission::updateOrCreate(
                [
                    'name' => $name,
                    'guard_name' => 'api',
                    'workspace_id' => $workspaceRoot->id,
                ],
                []
            );
        }
        $this->command->info("Permisos de Superadmin creados/verificados.");
    }
}
