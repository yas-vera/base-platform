<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class WorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('workspaces')->insert([
            [
                'name' => 'Superadmin Workspace',
                'slug' => 'superadmin-root',
                'description' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);
    }
}
