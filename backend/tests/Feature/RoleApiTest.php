<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspaces;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Contracts\Auth\Authenticatable;
use Spatie\Permission\PermissionRegistrar;

class RoleApiTest extends TestCase
{
    use RefreshDatabase;

    protected $authToken;
    protected $workspaceId;
    /** @var User|Authenticatable */
    protected $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $workspace = Workspaces::where('slug', 'tech-solutions')->first();
        if (!$workspace) {
            $this->fail('Workspace "tech-solutions" not found. Ensure WorkspaceSeeder creates it.');
        }
        $this->workspaceId = $workspace->id;

        $adminUser = User::where('email', 'admin@example.com')->first();
        if (!$adminUser) {
            $this->fail('Admin user "admin@example.com" not found. Ensure UserSeeder creates it.');
        }
        $this->adminUser = $adminUser;

        $loginResponse = $this->postJson('/api/login', [
            'email' => $this->adminUser->email,
            'password' => '12345678',
        ]);

        $loginResponse->assertStatus(200);
        $this->authToken = $loginResponse->json('access_token');

        app(PermissionRegistrar::class)->setPermissionsTeamId($this->adminUser->workspace_id);

        $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);
    }

    /**
     * Test that verifies an authenticated user can delete an existing role.
     */
    public function test_can_list_roles()
    {
        Role::create([
            'name' => 'test_admin_role',
            'guard_name' => 'api',
            'workspace_id' => $this->workspaceId,
        ]);

        $res = $this->getJson('/api/roles');

        $res->assertStatus(200)
            ->assertJsonStructure(['data' => [['id', 'name', 'permissions']]]);
    }

    /**
     * Test that verifies an authenticated user can create a new role and assign permissions to it.
     */
    public function test_can_create_role_with_permissions()
    {
        Permission::firstOrCreate([
            'name' => 'manage users',
            'guard_name' => 'api',
            'workspace_id' => $this->workspaceId,
        ]);

        $res = $this->postJson('/api/roles', [
            'name' => 'editor',
            'guard_name' => 'api',
            'workspace_id' => $this->workspaceId,
            'permissions' => ['manage users']
        ]);

        $res->assertStatus(201)
            ->assertJsonFragment(['name' => 'editor'])
            ->assertJsonStructure(['message', 'data' => ['permissions']]);

        $this->assertDatabaseHas('roles', [
            'name' => 'editor',
            'guard_name' => 'api',
            'workspace_id' => $this->workspaceId,
        ]);
        $role = Role::where('name', 'editor')->where('workspace_id', $this->workspaceId)->first();
        $this->assertTrue($role->hasPermissionTo('manage users'));
    }

    /**
     * Test that verifies an authenticated user can view the details of a specific role.
     */
    public function test_can_show_specific_role()
    {
        $role = Role::create([
            'name' => 'moderator',
            'guard_name' => 'api',
            'workspace_id' => $this->workspaceId,
        ]);

        $res = $this->getJson("/api/roles/{$role->id}");

        $res->assertStatus(200)
            ->assertJsonFragment(['name' => 'moderator']);
    }

    /**
     * Test that verifies an authenticated user can update an existing role, including its permissions.
     */
    public function test_can_update_role()
    {
        Permission::firstOrCreate([
            'name' => 'edit users',
            'guard_name' => 'api',
            'workspace_id' => $this->workspaceId,
        ]);

        Permission::firstOrCreate([
            'name' => 'edit roles',
            'guard_name' => 'api',
            'workspace_id' => $this->workspaceId,
        ]);


        $role = Role::create([
            'name' => 'support',
            'guard_name' => 'api',
            'workspace_id' => $this->workspaceId,
        ]);

        $this->adminUser->refresh();
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->adminUser->workspace_id);

        $this->assertTrue(
            $this->adminUser->hasPermissionTo('edit roles'),
            "Admin user does not have 'edit roles' permission."
        );

        $res = $this->putJson("/api/roles/{$role->id}", [
            'name' => 'support_updated',
            'guard_name' => 'api',
            'workspace_id' => $this->workspaceId,
            'permissions' => ['edit users'],
        ]);

        $res->assertStatus(200)
            ->assertJsonFragment(['name' => 'support_updated']);

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'support_updated',
            'workspace_id' => $this->workspaceId,
        ]);

        $role->refresh();
        $this->assertTrue($role->hasPermissionTo('edit users'));
    }
    
    public function test_can_delete_role()
    {
        $role = Role::create([
            'name' => 'deletable_role',
            'guard_name' => 'api',
            'workspace_id' => $this->workspaceId,
        ]);

        $res = $this->deleteJson("/api/roles/{$role->id}");

        $res->assertStatus(200)
            ->assertJsonFragment(['message' => 'Role deleted successfully.']);

        $this->assertDatabaseMissing('roles', [
            'id' => $role->id,
            'workspace_id' => $this->workspaceId,
        ]);
    }

}
