<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->command->info("Caché de permisos de Spatie limpiada al inicio.");

        $this->call([
            WorkspaceSeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,
            UserSeeder::class
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->command->info("Caché de permisos de Spatie limpiada al finalizar.");
    }
}
