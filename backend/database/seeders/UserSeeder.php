<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    public function run(): void
    {

        $workspaceRoot = DB::table('workspaces')->where('slug', 'superadmin-root')->first();

        if (!$workspaceRoot) {
            $this->command->error('One or more required workspaces not found. Ensure WorkspaceSeeder ran correctly before UserSeeder.');
            return;
        }


        $superAdminRole = Role::where('name', 'superadmin')->where('workspace_id', $workspaceRoot->id)->first();

        if (!$superAdminRole ) {
            $this->command->error('One or more required roles not found. Ensure RoleSeeder ran correctly before UserSeeder.');
            return; 
        }

        $this->command->info("Creating users and assigning roles.");

        $userSuperadmin = User::firstOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('12345678'),
                'workspace_id' => $workspaceRoot->id,
            ]
        );
        $userSuperadmin->syncRoles([$superAdminRole]);
        $this->command->info("User '{$userSuperadmin->email}' created/updated and role '{$superAdminRole->name}' (WS: {$superAdminRole->workspace_id}) assigned.");

       
    }
}
