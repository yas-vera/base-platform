<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Collection; // Importar la clase Collection

class RoleSeeder extends Seeder
{
    protected $standardRoles = [
        'administrator' => [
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
            'delete permissions',
        ],
        
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->command->info("Caché de permisos de Spatie limpiada para RoleSeeder.");

        $workspaceSlugs = ['superadmin-root'];
        $workspaces = DB::table('workspaces')->whereIn('slug', $workspaceSlugs)->pluck('id', 'slug')->toArray();

        if (count($workspaces) !== count($workspaceSlugs)) {
            $this->command->error('One or more required workspaces not found. Ensure WorkspaceSeeder ran correctly.');
            return;
        }

        $standardWorkspaceSlugs = array_diff($workspaceSlugs, ['superadmin-root']);
        foreach ($standardWorkspaceSlugs as $slug) {
            $workspaceId = $workspaces[$slug];
            $this->seedStandardWorkspaceRoles($slug, $workspaceId);
        }

        $rootSlug = 'superadmin-root';
        $rootWsId = $workspaces[$rootSlug];
        $this->command->info("Configurando rol para Superadmin Workspace (WS ID: {$rootWsId}).");

        $rootPermissions = Permission::where('workspace_id', $rootWsId)->get();
        $superAdminRole = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'api', 'workspace_id' => $rootWsId]);
        $superAdminRole->syncPermissions($rootPermissions);

        $this->command->info("Rol '{$superAdminRole->name}' (WS: {$rootWsId}) creado/actualizado y permisos sincronizados.");
    }

    protected function seedStandardWorkspaceRoles(string $slug, int $workspaceId): void
    {
        $this->command->info("--- Configurando roles para '{$slug}' (WS ID: {$workspaceId}) ---");

        $permissionsMap = Permission::where('workspace_id', $workspaceId)
                                    ->get()
                                    ->keyBy('name');

        foreach ($this->standardRoles as $roleName => $permissionNames) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'api',
                'workspace_id' => $workspaceId
            ]);

            $permissionsToSync = [];
            $missingPermissions = [];

            if ($permissionNames === 'all') {
                $permissionsToSync = $permissionsMap->all();
            } else {
                $permissionsToSync = Collection::make($permissionNames)
                    ->map(function ($name) use ($permissionsMap, &$missingPermissions) {
                        $permission = $permissionsMap->get($name);
                        if (!$permission) {
                            $missingPermissions[] = $name;
                        }
                        return $permission;
                    })
                    ->filter()
                    ->values()
                    ->all();
            }
            
            $role->syncPermissions($permissionsToSync);

            if (!empty($missingPermissions)) {
                $this->command->warn("Permisos faltantes para el rol '{$roleName}' en WS {$workspaceId}: " . implode(', ', $missingPermissions));
            }

            $this->command->info("Rol '{$role->name}' creado/actualizado y sincronizado con " . count($permissionsToSync) . " permisos.");
        }
    }
}