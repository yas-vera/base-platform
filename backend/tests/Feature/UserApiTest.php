<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspaces;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Auth\Authenticatable;
use Spatie\Permission\PermissionRegistrar;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    protected $authToken;
    protected $workspaceId;
    /** @var User|Authenticatable */
    protected $adminUser;

    public function setUp(): void
    {
        parent::setUp();

        // 1. Run all seeders. This will create workspaces, roles, permissions, and users.
        $this->seed();

        // 2. Get the 'tech-solutions' workspace created by the seeder.
        $workspace = Workspaces::where('slug', 'tech-solutions')->first();
        if (!$workspace) {
            $this->fail('Workspace "tech-solutions" not found. Ensure WorkspaceSeeder creates it.');
        }
        $this->workspaceId = $workspace->id;

        // 3. Get the 'admin@example.com' admin user created by the UserSeeder.
        $adminUser = User::where('email', 'admin@example.com')->first();
        if (!$adminUser) {
            $this->fail('Admin user "admin@example.com" not found. Ensure UserSeeder creates it.');
        }
        $this->adminUser = $adminUser;

        // 4. Ensure the 'administrator' role has the necessary permissions.
        // The UserSeeder already assigns the 'administrator' role to the user.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $adminRole = Role::where('name', 'administrator')->where('workspace_id', $this->workspaceId)->first();
        if (!$adminRole) {
            $this->fail("Role 'administrator' not found for workspace ID {$this->workspaceId}.");
        }

        $permissionsNeeded = [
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
        ];
        $permissionObjects = [];
        foreach ($permissionsNeeded as $permName) {
            $permissionObjects[] = Permission::firstOrCreate([
                'name' => $permName,
                'guard_name' => 'api',
                'workspace_id' => $this->workspaceId,
            ]);
        }
        $adminRole->syncPermissions($permissionObjects);

        $this->adminUser->refresh();

        // 5. Authenticate the admin user to get the JWT token.
        $loginResponse = $this->postJson('/api/login', [
            'email' => $this->adminUser->email,
            'password' => '12345678',
        ]);
        $loginResponse->assertStatus(200);
        $this->authToken = $loginResponse->json('access_token');

        // 6. Configure the team ID for Spatie in the test context.
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->adminUser->workspace_id);

        // 7. Set default headers for all requests in this test.
        $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);
    }

    protected function getAuthToken(): string
    {
        return $this->authToken;
    }

    /**
     * Test that an authenticated user with appropriate permissions can list users.
     * It also verifies the JSON structure and pagination details.
     */
    public function test_can_list_users()
    {
        $token = $this->getAuthToken();
        User::factory()->count(2)->create(['workspace_id' => $this->workspaceId]);

        $response = $this->getJson('/api/users?per_page=2');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => ['id', 'name', 'email', 'roles', 'permissions']
                ],
                'current_page',
                'per_page',
                'total',
                'last_page'
            ]);

        $this->assertGreaterThanOrEqual(3, $response->json('total'));
        $this->assertEquals(2, $response->json('per_page'));
    }

    /**
     * Test that an authenticated user with appropriate permissions can create a new user,
     * assigning roles and direct permissions during creation.
     */
    public function test_can_create_user_with_roles_and_permissions()
    {
        $token = $this->getAuthToken();
        $workspace = Workspaces::where('slug', 'tech-solutions')->first();

        $adminRole = Role::firstOrCreate(['name' => 'administrator', 'guard_name' => 'api', 'workspace_id' => $workspace->id]);
        $editorRole = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'api', 'workspace_id' => $workspace->id]);
        $viewUsersPermission = Permission::firstOrCreate(['name' => 'view users', 'guard_name' => 'api', 'workspace_id' => $workspace->id]);
        $createUsersPermission = Permission::firstOrCreate(['name' => 'create users', 'guard_name' => 'api', 'workspace_id' => $workspace->id]);

        $response = $this->postJson('/api/users', [
            'name' => 'New Test User',
            'email' => 'newtest@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'workspace_id' => $workspace->id,
            'roles' => ['editor'],
            'permissions' => ['view users', 'create users']
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['email' => 'newtest@example.com'])
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'workspace_id',
                    'roles',
                    'permissions'
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'newtest@example.com',
            'workspace_id' => $workspace->id,
        ]);


        $newUser = User::where('email', 'newtest@example.com')->first();
        $this->assertTrue($newUser->hasRole('editor'));
        $this->assertTrue($newUser->hasPermissionTo('view users'));
        $this->assertTrue($newUser->hasPermissionTo('create users'));
    }

    /**
     * Test that an authenticated user with appropriate permissions can view a specific user's details.
     */
    public function test_can_view_a_user()
    {
        $workspace = Workspaces::where('slug', 'tech-solutions')->first();

        $userToView = User::factory()->create(['workspace_id' => $workspace->id]);

        $response = $this->getJson("/api/users/{$userToView->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['id' => $userToView->id, 'email' => $userToView->email]);
    }

    /**
     * Test that an authenticated user with appropriate permissions can update an existing user's details,
     * including their name, email, password, roles, and direct permissions.
     */
    public function test_can_update_a_user()
    {
        $workspace = Workspaces::where('slug', 'tech-solutions')->first();

        $userToUpdate = User::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Original Name',
            'email' => 'original@example.com',
            'password' => Hash::make('oldpassword'),
        ]);

        $response = $this->putJson("/api/users/{$userToUpdate->id}", [
            'name' => 'Updated User Name',
            'email' => 'updated@example.com',
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
            'workspace_id' => $workspace->id,
            'roles' => ['interviewer'],
            'permissions' => ['view users', 'edit users']
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => 'Updated User Name', 'email' => 'updated@example.com']);

        $this->assertDatabaseHas('users', [
            'id' => $userToUpdate->id,
            'name' => 'Updated User Name',
            'email' => 'updated@example.com',
            'workspace_id' => $workspace->id,
        ]);


        $userToUpdate->refresh();
        $this->assertTrue($userToUpdate->hasRole('interviewer'));
        $this->assertTrue($userToUpdate->hasPermissionTo('view users'));
        $this->assertTrue($userToUpdate->hasPermissionTo('edit users'));
    }

    /**
     * Test that an authenticated user with appropriate permissions can delete an existing user.
     */
    public function test_can_delete_a_user()
    {
        $token = $this->getAuthToken();
        $workspace = Workspaces::where('slug', 'tech-solutions')->first();


        $userToDelete = User::factory()->create(['workspace_id' => $workspace->id]);

        $response = $this->deleteJson("/api/users/{$userToDelete->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['message' => 'User deleted successfully.']);

        $this->assertDatabaseMissing('users', ['id' => $userToDelete->id]);
    }
}
