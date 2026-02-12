<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Workspaces;
use App\Models\Interview;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Contracts\Auth\Authenticatable;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Log;

class InterviewApiTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    /** @var User|Authenticatable */
    protected $adminUser;
    protected $workspaceId;

    public function setUp(): void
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

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $adminRole = Role::where('name', 'administrator')->where('workspace_id', $this->workspaceId)->first();
        if (!$adminRole) {
            $this->fail("Role 'administrator' not found for workspace ID {$this->workspaceId}.");
        }

        $permissionsNeeded = [
            'view interview',
            'create interview',
            'edit interview',
            'delete interview',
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


        $loginResponse = $this->postJson('/api/login', [
            'email' => $this->adminUser->email,
            'password' => '12345678',
        ]);
        $loginResponse->assertStatus(200);
        $authToken = $loginResponse->json('access_token');

        $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $authToken,
        ]);
    }

    /**
     * Test that an authorized user can list interviews.
     */
    public function test_authorized_user_can_list_interviews(): void
    {
        Interview::factory()->count(15)->create([
            'workspace_id' => $this->workspaceId,
            'id_user_created' => $this->adminUser->id
        ]);

        $response = $this->getJson('/api/interviews?per_page=20');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'message',
            'data' => [
                '*' => [
                    'id',
                    'code',
                    'name',
                    'status',
                    'workspace_id',
                    'id_user_created',
                    'created_at',
                    'updated_at',
                ]
            ],
            'total',
            'per_page'
        ]);
    }

    /**
     * Test that an authorized user can create an interview.
     */
    public function test_authorized_user_can_create_interview(): void
    {
        $data = [
            'name' => 'New interview',
            'workspace_id' => $this->workspaceId,
            'id_user_created' => $this->adminUser->id,
            'status' => true,
        ];

        $response = $this->postJson('/api/interviews', $data);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'name' => 'New interview',
                'workspace_id' => $this->workspaceId,
                'id_user_created' => $this->adminUser->id,
            ]);

        $this->assertDatabaseHas('interviews', [
            'name' => 'New interview',
            'workspace_id' => $this->workspaceId,
            'id_user_created' => $this->adminUser->id,
        ]);
    }

    /**
     * Test that an authorized user can view a specific interview.
     */
    public function test_authorized_user_can_update_interview(): void
    {
        $interview = Interview::factory()->create([
            'workspace_id' => $this->workspaceId,
            'id_user_created' => $this->adminUser->id
        ]);

        $updatedData = [
            'name' => 'Name update',
            'status' => false,
        ];

        $response = $this->putJson("/api/interviews/{$interview->id}", $updatedData);

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => 'Name update']);

        $this->assertDatabaseHas('interviews', [
            'id' => $interview->id,
            'name' => 'Name update',
        ]);
    }

    /**
     * Test that an authorized user can delete an interview.
     */
    public function test_authorized_user_can_delete_interview(): void
    {
        $interview = Interview::factory()->create([
            'workspace_id' => $this->workspaceId,
            'id_user_created' => $this->adminUser->id
        ]);

        $response = $this->deleteJson("/api/interviews/{$interview->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Interview disabled successfully']);

        $this->assertDatabaseHas('interviews', [
            'id' => $interview->id,
            'status' => false
        ]);
    }

    /**
     * Test that a 404 error is received when trying to view a nonexistent interview.
     */
    public function test_can_not_view_nonexistent_interview(): void
    {
        // Authentication and permissions are handled in setUp().
        $nonExistentId = Interview::max('id') + 1;
        $response = $this->getJson("/api/interviews/{$nonExistentId}");

        $response->assertStatus(404);
    }

    /**
     * Test that an interview cannot be created with invalid data (missing required fields).
     */
    public function test_can_not_create_interview_with_invalid_data(): void
    {
        // We try to create an interview without the 'name' and 'workspace_id' fields.
        $response = $this->postJson('/api/interviews', [
            'id_user_created' => $this->adminUser->id,
            'status' => true,
        ]);

        // We only assert the 'name' validation error, as the API correctly infers
        // the workspace_id from the authenticated user.
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    /**
     * Test that an interview cannot be updated with invalid data.
     */
    public function test_can_not_update_interview_with_invalid_data(): void
    {
        $interview = Interview::factory()->create([
            'workspace_id' => $this->workspaceId,
            'id_user_created' => $this->adminUser->id
        ]);

        $updatedData = [
            'name' => '',
            'status' => true,
        ];

        $response = $this->putJson("/api/interviews/{$interview->id}", $updatedData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->assertDatabaseHas('interviews', [
            'id' => $interview->id,
            'name' => $interview->name,
        ]);
    }

    /**
     * Test that a 404 error is received when trying to delete a nonexistent interview.
     */
    public function test_can_not_delete_nonexistent_interview(): void
    {
        $nonExistentId = Interview::max('id') + 1; // Un ID que sabemos que no existe
        $response = $this->deleteJson("/api/interviews/{$nonExistentId}");

        $response->assertStatus(404);
        $response->assertJson(['message' => 'Interview not found']); // O el mensaje de error que maneje tu API
    }

    /**
     * Test that a user without 'create interview' permission cannot create an interview.
     */
    public function test_unauthorized_user_cannot_create_interview(): void
    {
        $unauthorizedUser = User::factory()->create([
            'workspace_id' => $this->workspaceId,
            'email' => 'unauthorized@example.com',
            'password' => bcrypt('password123'),
        ]);

        $unauthorizedLoginResponse = $this->postJson('/api/login', [
            'email' => $unauthorizedUser->email,
            'password' => 'password123',
        ]);
        $unauthorizedAuthToken = $unauthorizedLoginResponse->json('access_token');

        $data = [
            'name' => 'Unauthorized Interview',
            'workspace_id' => $this->workspaceId,
            'id_user_created' => $unauthorizedUser->id,
            'status' => true,
        ];

        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $unauthorizedAuthToken,
        ])->postJson('/api/interviews', $data);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('interviews', ['name' => 'Unauthorized Interview']);
    }
    
}
