<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Workspaces;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Contracts\Auth\Authenticatable;
use Spatie\Permission\PermissionRegistrar;

class PermissionApiTest extends TestCase
{
  use RefreshDatabase;
  use WithFaker;

  protected $headers = [];
  /** @var User|Authenticatable */
  protected $adminUser;
  /** @var User|Authenticatable */
  protected $superAdminUser;
  protected $workspaceId;
  protected $authToken;

  protected function setUp(): void
  {
    parent::setUp();

    // 1. Run all seeders to populate the database
    $this->seed();

    // 2. Get a workspace from the seeders for the adminUser.
    $workspace = Workspaces::where('slug', 'tech-solutions')->first();
    if (!$workspace) {
      $this->fail('Workspace "tech-solutions" not found. Ensure WorkspaceSeeder creates it.');
    }
    $this->workspaceId = $workspace->id;

    // 3. Get the admin user from the seeders.
    $adminUser = User::where('email', 'admin@example.com')->first();
    if (!$adminUser) {
      $this->fail('Admin user "admin@example.com" not found. Ensure UserSeeder creates it.');
    }
    $this->adminUser = $adminUser;

    // 4. Get the SuperAdmin user from the seeders.
    $superAdminUser = User::where('email', 'superadmin@example.com')->first();
    if (!$superAdminUser) {
      $this->fail('SuperAdmin user "superadmin@example.com" not found. Ensure UserSeeder creates it.');
    }
    $this->superAdminUser = $superAdminUser;


    // 5. Simulate a real login to get a JWT token for the ADMIN USER (default for most tests).
    $loginResponse = $this->postJson('/api/login', [
      'email' => $this->adminUser->email,
      'password' => '12345678',
    ]);

    $loginResponse->assertStatus(200);
    $this->authToken = $loginResponse->json('access_token');

    // 6. Set the team/workspace ID for Spatie for the ADMIN USER.
    app(PermissionRegistrar::class)->setPermissionsTeamId($this->adminUser->workspace_id);

    // 7. Set default JSON headers for all requests (using the adminUser's token).
    $this->withHeaders([
      'Accept' => 'application/json',
      'Authorization' => 'Bearer ' . $this->authToken,
    ]);
  }

  /**
   * Test that an authorized user can list permissions.
   */
  public function test_authorized_user_can_list_permissions()
  {

    Permission::firstOrCreate(['name' => 'view permissions', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);
    $this->adminUser->givePermissionTo('view permissions');
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->adminUser->refresh();

    Permission::create(['name' => 'manage posts', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);
    Permission::create(['name' => 'view reports', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);
    $initialPermissionsCount = Permission::where('workspace_id', $this->workspaceId)->count();

    $response = $this->getJson('/api/permissions?per_page=100');

    $response->assertStatus(200)
      ->assertJsonFragment(['name' => 'manage posts'])
      ->assertJsonFragment(['name' => 'view reports'])
      ->assertJsonFragment(['total' => $initialPermissionsCount]);
  }

  /**
   * Test that an authorized user can create a permission.
   */
  public function test_authorized_user_can_create_permission()
  {
    $data = [
      'name' => 'delete posts',
      'guard_name' => 'api',
      'workspace_id' => $this->workspaceId
    ];

    $response = $this->postJson('/api/permissions', $data);

    $response->assertStatus(201)
      ->assertJsonFragment(['name' => 'delete posts'])
      ->assertJsonFragment(['workspace_id' => $this->workspaceId]);

    $this->assertDatabaseHas('permissions', [
      'name' => 'delete posts',
      'guard_name' => 'api',
      'workspace_id' => $this->workspaceId
    ]);
  }

  /**
   * Test that a duplicate permission cannot be created within the same workspace.
   */
  public function test_cannot_create_duplicate_permission_in_same_workspace()
  {
    Permission::create(['name' => 'view dashboard', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);

    $response = $this->postJson('/api/permissions', [
      'name' => 'view dashboard',
      'guard_name' => 'api',
      'workspace_id' => $this->workspaceId
    ]);

    $response->assertStatus(422)
      ->assertJsonValidationErrors(['name']);
  }

  /**
   * Test that the same permission can be created in a different workspace (using SuperAdmin).
   */
  public function test_can_create_same_permission_in_different_workspace()
  {
    $loginResponse = $this->postJson('/api/login', [
      'email' => $this->superAdminUser->email,
      'password' => '12345678',
    ]);
    $loginResponse->assertStatus(200);
    $superAdminToken = $loginResponse->json('access_token');

    app(PermissionRegistrar::class)->setPermissionsTeamId($this->superAdminUser->workspace_id);

    $this->withHeaders([
      'Accept' => 'application/json',
      'Authorization' => 'Bearer ' . $superAdminToken,
    ]);

    $anotherWorkspace = Workspaces::where('slug', 'global-dynamics')->first();
    if (!$anotherWorkspace) {
      $this->fail('Workspace "global-dynamics" not found. Ensure WorkspaceSeeder creates it.');
    }

    $data = [
      'name' => 'view dashboard',
      'guard_name' => 'api',
      'workspace_id' => $anotherWorkspace->id
    ];

    $response = $this->postJson('/api/permissions', $data);

    $response->assertStatus(201)
      ->assertJsonFragment(['name' => 'view dashboard'])
      ->assertJsonFragment(['workspace_id' => $anotherWorkspace->id]);

    $this->assertDatabaseHas('permissions', [
      'name' => 'view dashboard',
      'guard_name' => 'api',
      'workspace_id' => $anotherWorkspace->id
    ]);

    $this->withHeaders([
      'Accept' => 'application/json',
      'Authorization' => 'Bearer ' . $this->authToken,
    ]);
    app(PermissionRegistrar::class)->setPermissionsTeamId($this->adminUser->workspace_id);
  }

  /**
   * Test that an authorized user can view a specific permission.
   */
  public function test_authorized_user_can_show_specific_permission()
  {
    $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);

    $response = $this->getJson("/api/permissions/{$permission->id}");

    $response->assertStatus(200)
      ->assertJsonFragment(['name' => 'manage roles'])
      ->assertJsonFragment(['id' => $permission->id]);
  }

  /**
   * Test that an authorized user can update a permission.
   */
  public function test_authorized_user_can_update_permission()
  {
    $permission = Permission::create(['name' => 'old name', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);

    $response = $this->putJson("/api/permissions/{$permission->id}", [
      'name' => 'new name',
      'guard_name' => 'api',
      'workspace_id' => $this->workspaceId
    ]);

    $response->assertStatus(200)
      ->assertJsonFragment(['name' => 'new name'])
      ->assertJsonFragment(['id' => $permission->id]);

    $this->assertDatabaseHas('permissions', [
      'id' => $permission->id,
      'name' => 'new name',
      'workspace_id' => $this->workspaceId
    ]);
  }

  /**
   * Test that a permission cannot be updated to an already existing name in the same workspace.
   */
  public function test_cannot_update_to_existing_permission_name_in_same_workspace()
  {
    Permission::create(['name' => 'existing', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);

    $permissionToUpdate = Permission::create(['name' => 'to-change', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);

    $response = $this->putJson("/api/permissions/{$permissionToUpdate->id}", [
      'name' => 'existing',
      'guard_name' => 'api',
      'workspace_id' => $this->workspaceId
    ]);

    $response->assertStatus(422)
      ->assertJsonValidationErrors(['name']);
  }

  /**
   * Test that an authorized user can delete a permission.
   */
  public function test_authorized_user_can_delete_permission()
  {
    $permission = Permission::create(['name' => 'temporary', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);

    $response = $this->deleteJson("/api/permissions/{$permission->id}");

    $response->assertStatus(200);
    $this->assertDatabaseMissing('permissions', ['id' => $permission->id]);
  }

  /**
   * Test that an unauthorized user cannot create a permission.
   */
  public function test_unauthorized_user_cannot_create_permission()
  {
    /** @var User|Authenticatable */
    $unauthorizedUser = User::factory()->create([
      'email' => $this->faker->unique()->safeEmail,
      'password' => Hash::make('password'),
      'workspace_id' => $this->workspaceId,
    ]);
    $unauthorizedUser->syncRoles([]);

    $loginResponse = $this->postJson('/api/login', [
      'email' => $unauthorizedUser->email,
      'password' => 'password',
    ]);
    $loginResponse->assertStatus(200);
    $unauthorizedToken = $loginResponse->json('access_token');

    app(PermissionRegistrar::class)->setPermissionsTeamId($unauthorizedUser->workspace_id);

    $data = [
      'name' => 'forbidden permission',
      'guard_name' => 'api',
      'workspace_id' => $this->workspaceId
    ];

    $response = $this->postJson('/api/permissions', $data, [
      'Authorization' => 'Bearer ' . $unauthorizedToken,
      'Accept' => 'application/json'
    ]);

    $response->assertStatus(403);
  }

  /**
   * Test that an unauthorized user cannot update a permission.
   */
  public function test_unauthorized_user_cannot_update_permission()
  {
    $permission = Permission::create(['name' => 'editable', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);

    /** @var User|Authenticatable */
    $unauthorizedUser = User::factory()->create([
      'email' => $this->faker->unique()->safeEmail,
      'password' => Hash::make('password'),
      'workspace_id' => $this->workspaceId,
    ]);
    $unauthorizedUser->syncRoles([]);

    $loginResponse = $this->postJson('/api/login', [
      'email' => $unauthorizedUser->email,
      'password' => 'password',
    ]);
    $loginResponse->assertStatus(200);
    $unauthorizedToken = $loginResponse->json('access_token');

    app(PermissionRegistrar::class)->setPermissionsTeamId($unauthorizedUser->workspace_id);

    $response = $this->putJson("/api/permissions/{$permission->id}", [
      'name' => 'new forbidden name',
      'guard_name' => 'api',
      'workspace_id' => $this->workspaceId
    ], [
      'Authorization' => 'Bearer ' . $unauthorizedToken,
      'Accept' => 'application/json'
    ]);

    $response->assertStatus(403);
  }

  /**
   * Test that an unauthorized user cannot delete a permission.
   */
  public function test_unauthorized_user_cannot_delete_permission()
  {
    $permission = Permission::create(['name' => 'deletable', 'guard_name' => 'api', 'workspace_id' => $this->workspaceId]);

    /** @var User|Authenticatable */
    $unauthorizedUser = User::factory()->create([
      'email' => $this->faker->unique()->safeEmail,
      'password' => Hash::make('password'),
      'workspace_id' => $this->workspaceId,
    ]);
    $unauthorizedUser->syncRoles([]);

    $loginResponse = $this->postJson('/api/login', [
      'email' => $unauthorizedUser->email,
      'password' => 'password',
    ]);
    $loginResponse->assertStatus(200);
    $unauthorizedToken = $loginResponse->json('access_token');

    app(PermissionRegistrar::class)->setPermissionsTeamId($unauthorizedUser->workspace_id);

    $response = $this->deleteJson("/api/permissions/{$permission->id}", [], [
      'Authorization' => 'Bearer ' . $unauthorizedToken,
      'Accept' => 'application/json'
    ]);

    $response->assertStatus(403);
    $this->assertDatabaseHas('permissions', ['id' => $permission->id]);
  }
}
