<?php
namespace Tests\Feature;
use App\Models\Interview;
use App\Models\User;
use App\Models\Workspaces;
use Database\Seeders\InterviewSeeder;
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

class MetricsApiTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;
    protected $authToken;
    protected $superadminWorkspaceId;
    /** @var User|Authenticatable */
    protected $superadminUser;
    protected $idInterview;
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

        $candidate = User::where('email', 'candidate@example.com')->first();
        if (!$candidate) {
            $this->fail("Candidate user not found.");
        }
        $interview = Interview::withoutGlobalScopes()
            ->where("workspace_id", $candidate->workspace_id)
            ->first();
        if (!$interview) {
            $this->fail("Interview not found.");
        }
        $this->idInterview = $interview->id;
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
    public function test_authorized_user_can_list_metrics()
    {
        $response = $this->getJson('/api/metrics', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                ],
                'current_page',
                'per_page',
                'total',
                'last_page'
            ]);

        $this->assertGreaterThanOrEqual(1, $response->json('total'));
    }

    public function test_authorized_user_can_create_metrics()
    {
        $data = [
            "interview_id" => $this->idInterview,
            "questions" => [
                [
                    "question" => "What is your name?",
                    "answer" => "John"
                ]
            ],
            "times_response" => 10.05,
            "stress_index" => 10.05
        ];
        $response = $this->post('/api/metrics/interview', $data, [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authToken,
        ]);

        $response->assertStatus(201);
        //     ->assertJsonStructure([
        //         'message',
        //         'data' => [
        //             'id',
        //             'name',
        //             'description',
        //             'type',
        //             'value',
        //             'workspace_id',
        //             'created_at',
        //             'updated_at',
        //         ],
        //     ]);

        // $this->assertDatabaseHas('metrics', [
        //     'name' => 'test',
        //     'description' => 'test',
        //     'type' => 'test',
        //     'value' => 'test',
        //     'workspace_id' => $this->superadminWorkspaceId,
        // ]);
    }
}
