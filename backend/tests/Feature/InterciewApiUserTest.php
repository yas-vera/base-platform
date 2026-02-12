<?php

namespace Tests\Feature;

use App\Models\Interview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Workspaces;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Contracts\Auth\Authenticatable;
use Spatie\Permission\PermissionRegistrar;

class InterciewApiUserTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    /** @var User|Authenticatable */
    protected $candidateUser;
    protected $workspaceId;
    protected $code;
    public function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $workspace = Workspaces::where('slug', 'tech-solutions')->first();
        if (!$workspace) {
            $this->fail('Workspace "tech-solutions" not found. Ensure WorkspaceSeeder creates it.');
        }
        $this->workspaceId = $workspace->id;

        $candidateUser = User::where('email', 'candidate@example.com')->first();
        if (!$candidateUser) {
            $this->fail('Admin user "candidate@example.com" not found. Ensure UserSeeder creates it.');
        }
        $this->candidateUser = $candidateUser;
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $candidateRol = Role::where('name', 'candidate')->where('workspace_id', $this->workspaceId)->first();
        if (!$candidateRol) {
            $this->fail("Role 'candidate' not found for workspace ID {$this->workspaceId}.");
        }
        $permission = Permission::firstOrCreate(
            ['name' => 'view own applications', 'workspace_id' => $this->workspaceId]
        );
        $candidateRol->syncPermissions($permission);
        $this->candidateUser->refresh();

        $loginResponse = $this->postJson('/api/login', [
            'email' => $this->candidateUser->email,
            'password' => '12345678',
        ]);
        $loginResponse->assertStatus(200);
        $authToken = $loginResponse->json('access_token');
        $interviews = Interview::where('workspace_id', $this->workspaceId)
            ->where('status', true)
            // ->where('code', '=', $code)
            ->first();
        if (!$interviews) {
            $this->fail('interviews code not found from workspace : ' . $this->workspaceId);
        }
        $this->code = $interviews->code;


        $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $authToken,
        ]);
    }

    /**
     * Test that a valid interview code can be successfully validated.
     */
    public function test_validate_code_interview()
    {
        // $code = "IV-20250801_134708-8ZTE";
        $api = "/api/interviews/validate/$this->code";
        $response = $this->postJson($api);
        $response->assertStatus(200);
    }

    /**
     * Test that an invalid or non-existent interview code returns a 404 Not Found error.
     */
    public function test_validate_code_interview_not_found()
    {
        $code = "IV-20250801_134708-8ZTE-123";
        $response = $this->postJson("/api/interviews/validate/$code");
        $response->assertStatus(404);
    }

    /**
     * Test that a valid interview code can be successfully activated.
     * This implies the API logic handles marking the interview as active or ready for the user.
     */
    public function test_activate_interview()
    {
        $response = $this->postJson("/api/interviews/activate/$this->code");
        $response->assertStatus(200);
    }

    /**
     * Test that an attempt to activate an invalid or non-existent interview code returns a 404 Not Found error.
     */
    public function test_activate_interview_not_found()
    {
        $code = "IV-20250801_134708-8ZTE-123";
        $response = $this->postJson("/api/interviews/activate/$code");
        $response->assertStatus(404);
    }
}
