<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspaces;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Contracts\Auth\Authenticatable;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;

class WorkspaceApiTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    protected $authToken;
    protected $superadminWorkspaceId;
    /** @var User|Authenticatable */
    protected $superadminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Run all seeders. This will create workspaces, roles, permissions, and users.
        $this->seed();

        // 2. Get the 'superadmin-root' workspace created by the seeder.
        $superadminWorkspace = Workspaces::where('slug', 'superadmin-root')->first();
        if (!$superadminWorkspace) {
            $this->fail('Workspace "superadmin-root" not found. Ensure WorkspaceSeeder creates it.');
        }
        $this->superadminWorkspaceId = $superadminWorkspace->id;

        // 3. Get the 'superadmin@example.com' superadmin user created by the UserSeeder.
        $superadminUser = User::where('email', 'superadmin@example.com')->first();
        if (!$superadminUser) {
            $this->fail('Superadmin user "superadmin@example.com" not found. Ensure UserSeeder creates it.');
        }
        $this->superadminUser = $superadminUser;

        // 4. Ensure that the 'superadmin' role has the necessary permissions to manage workspaces.
        app(PermissionRegistrar::class)->forgetCachedPermissions(); // Limpiar caché de Spatie
        $superadminRole = Role::where('name', 'superadmin')->where('workspace_id', $this->superadminWorkspaceId)->first();
        if (!$superadminRole) {
            $this->fail("Role 'superadmin' not found for workspace ID {$this->superadminWorkspaceId}.");
        }

        $permissionsNeeded = [
            'view workspaces',
            'create workspaces',
            'edit workspaces',
            'delete workspaces',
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
        ];
        $permissionObjects = [];
        foreach ($permissionsNeeded as $permName) {
            $permissionObjects[] = Permission::firstOrCreate([
                'name' => $permName,
                'guard_name' => 'api',
                'workspace_id' => $this->superadminWorkspaceId,
            ]);
        }
        $superadminRole->syncPermissions($permissionObjects);
        $this->superadminUser->refresh();

        // 5. Authenticate the superadmin user to get the JWT token.
        $loginResponse = $this->postJson('/api/login', [
            'email' => $this->superadminUser->email,
            'password' => '12345678',
        ]);
        $loginResponse->assertStatus(200);
        $this->authToken = $loginResponse->json('access_token');

        app(PermissionRegistrar::class)->setPermissionsTeamId($this->superadminUser->workspace_id);
    }

    /**
     * Test that an authorized user (superadmin) can list workspaces.
     */
    public function test_authorized_user_can_list_workspaces()
    {
        $response = $this->getJson('/api/workspaces', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => ['id', 'name', 'slug', 'description', 'created_at', 'updated_at']
                ],
                'current_page',
                'per_page',
                'total',
                'last_page'
            ])
            ->assertJsonFragment(['name' => 'Tech Solutions'])
            ->assertJsonFragment(['name' => 'Global Dynamics Inc.'])
            ->assertJsonFragment(['name' => 'Superadmin Workspace']);

        $this->assertGreaterThanOrEqual(3, $response->json('total'));
    }

    /**
     * Test that an authorized user (superadmin) can create a workspace.
     */
    public function test_authorized_user_can_create_workspace()
    {
        $newWorkspaceData = [
            'name' => 'New Test Workspace',
            'slug' => 'new-test-workspace',
            'description' => 'This is a new workspace created for testing purposes.',
        ];

        $response = $this->postJson('/api/workspaces', $newWorkspaceData, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['name' => 'New Test Workspace'])
            ->assertJsonFragment(['slug' => 'new-test-workspace']);

        $this->assertDatabaseHas('workspaces', [
            'name' => 'New Test Workspace',
            'slug' => 'new-test-workspace',
        ]);
    }

    /**
     * Test that a workspace cannot be created with a duplicate name.
     */
    public function test_cannot_create_duplicate_workspace_name()
    {

        Workspaces::create([
            'name' => 'Existing Workspace',
            'slug' => 'existing-workspace',
            'description' => 'Description',
        ]);

        $newWorkspaceData = [
            'name' => 'Existing Workspace',
            'slug' => 'another-unique-slug',
            'description' => 'Another description',
        ];

        $response = $this->postJson('/api/workspaces', $newWorkspaceData, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    /**
     * Test that a workspace cannot be created with a duplicate slug.
     */
    public function test_cannot_create_duplicate_workspace_slug()
    {
        Workspaces::create([
            'name' => 'Unique Name',
            'slug' => 'existing-slug',
            'description' => 'Description',
        ]);

        $newWorkspaceData = [
            'name' => 'Another Unique Name',
            'slug' => 'existing-slug',
            'description' => 'Another description',
        ];

        $response = $this->postJson('/api/workspaces', $newWorkspaceData, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);
    }

    /**
     * Test that an authorized user (superadmin) can view a specific workspace.
     */
    public function test_authorized_user_can_show_specific_workspace()
    {
        $workspace = Workspaces::where('slug', 'tech-solutions')->first();

        $response = $this->getJson("/api/workspaces/{$workspace->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => 'Tech Solutions'])
            ->assertJsonFragment(['id' => $workspace->id]);
    }

    /**
     * Test that an authorized user (superadmin) can update a workspace.
     */
    public function test_authorized_user_can_update_workspace()
    {
        $workspaceToUpdate = Workspaces::create([
            'name' => 'Old Workspace Name',
            'slug' => 'old-workspace-slug',
            'description' => 'Old description',
        ]);

        $updatedData = [
            'name' => 'Updated Workspace Name',
            'slug' => 'updated-workspace-slug',
            'description' => 'Updated description for the workspace.',
        ];

        $response = $this->putJson("/api/workspaces/{$workspaceToUpdate->id}", $updatedData, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => 'Updated Workspace Name'])
            ->assertJsonFragment(['slug' => 'updated-workspace-slug']);

        $this->assertDatabaseHas('workspaces', [
            'id' => $workspaceToUpdate->id,
            'name' => 'Updated Workspace Name',
            'slug' => 'updated-workspace-slug',
        ]);
    }

    /**
     * Test that a workspace cannot be updated to an already existing name.
     */
    public function test_cannot_update_workspace_to_duplicate_name()
    {
        Workspaces::create(['name' => 'Existing Name', 'slug' => 'existing-name', 'description' => 'Desc']);
        $workspaceToUpdate = Workspaces::create(['name' => 'To Be Changed', 'slug' => 'to-be-changed', 'description' => 'Desc']);

        $updatedData = [
            'name' => 'Existing Name',
            'slug' => 'to-be-changed',
            'description' => 'Updated description',
        ];

        $response = $this->putJson("/api/workspaces/{$workspaceToUpdate->id}", $updatedData, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    /**
     * Test that a workspace cannot be updated to an already existing slug.
     */
    public function test_cannot_update_workspace_to_duplicate_slug()
    {
        Workspaces::create(['name' => 'Unique Name A', 'slug' => 'existing-slug', 'description' => 'Desc']);
        $workspaceToUpdate = Workspaces::create(['name' => 'Unique Name B', 'slug' => 'to-be-changed-slug', 'description' => 'Desc']);

        $updatedData = [
            'name' => 'Unique Name B',
            'slug' => 'existing-slug',
            'description' => 'Updated description',
        ];

        $response = $this->putJson("/api/workspaces/{$workspaceToUpdate->id}", $updatedData, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);
    }

    /**
     * Test that an authorized user (superadmin) can delete a workspace.
     */
    public function test_authorized_user_can_delete_workspace()
    {
        $workspaceToDelete = Workspaces::create([
            'name' => 'Temporary Workspace',
            'slug' => 'temporary-workspace',
            'description' => 'This workspace will be deleted.',
        ]);

        $response = $this->deleteJson("/api/workspaces/{$workspaceToDelete->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['message' => 'Workspace deleted successfully.']);

        $this->assertDatabaseMissing('workspaces', ['id' => $workspaceToDelete->id]);
    }

    /**
     * Test that an unauthorized user (non-superadmin) cannot create a workspace.
     */
    public function test_unauthorized_user_cannot_create_workspace()
    {

        $techSolutionsWorkspace = Workspaces::where('slug', 'tech-solutions')->first();
        if (!$techSolutionsWorkspace) {
            $this->fail('Workspace "tech-solutions" not found. Ensure WorkspaceSeeder creates it.');
        }


        $candidateRole = Role::where('name', 'candidate')->where('workspace_id', $techSolutionsWorkspace->id)->first();
        if (!$candidateRole) {
            $this->fail("Role 'candidate' not found for workspace ID {$techSolutionsWorkspace->id}. Ensure RoleSeeder creates it.");
        }

        /** @var User $unauthorizedUser */
        $unauthorizedUser = User::factory()->create([
            'email' => $this->faker->unique()->safeEmail,
            'password' => Hash::make('password'),
            'workspace_id' => $techSolutionsWorkspace->id,
        ]);
        $unauthorizedUser->assignRole($candidateRole);


        $this->actingAs($unauthorizedUser, 'api');

        app(PermissionRegistrar::class)->setPermissionsTeamId($unauthorizedUser->workspace_id);

        $newWorkspaceData = [
            'name' => 'Forbidden Workspace',
            'slug' => 'forbidden-workspace',
            'description' => 'Attempt to create by unauthorized user.',
        ];

        $response = $this->postJson('/api/workspaces', $newWorkspaceData, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . JWTAuth::fromUser($unauthorizedUser),
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('workspaces', ['slug' => 'forbidden-workspace']);
    }

    /**
     * Test that an unauthorized user (non-superadmin) cannot update a workspace.
     */
    public function test_unauthorized_user_cannot_update_workspace()
    {
        $workspaceToUpdate = Workspaces::create([
            'name' => 'Unauthorized Update',
            'slug' => 'unauthorized-update',
            'description' => 'This workspace should not be updated.',
        ]);

        $techSolutionsWorkspace = Workspaces::where('slug', 'tech-solutions')->first();
        if (!$techSolutionsWorkspace) {
            $this->fail('Workspace "tech-solutions" not found. Ensure WorkspaceSeeder creates it.');
        }

        $candidateRole = Role::where('name', 'candidate')->where('workspace_id', $techSolutionsWorkspace->id)->first();
        if (!$candidateRole) {
            $this->fail("Role 'candidate' not found for workspace ID {$techSolutionsWorkspace->id}. Ensure RoleSeeder creates it.");
        }

        /** @var User $unauthorizedUser */
        $unauthorizedUser = User::factory()->create([
            'email' => $this->faker->unique()->safeEmail,
            'password' => Hash::make('password'),
            'workspace_id' => $techSolutionsWorkspace->id,
        ]);
        $unauthorizedUser->assignRole($candidateRole);

        $this->actingAs($unauthorizedUser, 'api');

        app(PermissionRegistrar::class)->setPermissionsTeamId($unauthorizedUser->workspace_id);

        $updatedData = [
            'name' => 'Attempted Update Name',
            'slug' => 'attempted-update-slug',
            'description' => 'Attempted update description.',
        ];

        $response = $this->putJson("/api/workspaces/{$workspaceToUpdate->id}", $updatedData, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . JWTAuth::fromUser($unauthorizedUser),
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseHas('workspaces', ['name' => 'Unauthorized Update']);
    }

    /**
     * Test that an unauthorized user (non-superadmin) cannot delete a workspace.
     */
    public function test_unauthorized_user_cannot_delete_workspace()
    {
        $workspaceToDelete = Workspaces::create([
            'name' => 'Unauthorized Delete',
            'slug' => 'unauthorized-delete',
            'description' => 'This workspace should not be deleted.',
        ]);

        $techSolutionsWorkspace = Workspaces::where('slug', 'tech-solutions')->first();
        if (!$techSolutionsWorkspace) {
            $this->fail('Workspace "tech-solutions" not found. Ensure WorkspaceSeeder creates it.');
        }

        $candidateRole = Role::where('name', 'candidate')->where('workspace_id', $techSolutionsWorkspace->id)->first();
        if (!$candidateRole) {
            $this->fail("Role 'candidate' not found for workspace ID {$techSolutionsWorkspace->id}. Ensure RoleSeeder creates it.");
        }

        /** @var User $unauthorizedUser */
        $unauthorizedUser = User::factory()->create([
            'email' => $this->faker->unique()->safeEmail,
            'password' => Hash::make('password'),
            'workspace_id' => $techSolutionsWorkspace->id,
        ]);
        $unauthorizedUser->assignRole($candidateRole);

        $this->actingAs($unauthorizedUser, 'api');

        app(PermissionRegistrar::class)->setPermissionsTeamId($unauthorizedUser->workspace_id);

        $response = $this->deleteJson("/api/workspaces/{$workspaceToDelete->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . JWTAuth::fromUser($unauthorizedUser),
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseHas('workspaces', ['id' => $workspaceToDelete->id]);
    }

}
