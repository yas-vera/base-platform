<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Workspaces;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $email = 'admin@example.com';
        $password = '12345678';

        $response = $this->postJson('/api/login', [
            'email' => $email,
            'password' => $password,
        ]);


        $response->assertStatus(200)
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in'
            ])
            ->assertJson([
                'token_type' => 'bearer',
            ]);
    }

    /**
     * Test that a user cannot log in with invalid credentials.
     *
     * @return void
     */
    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'email'
                ]
            ])
            ->assertJson([
                'message' => 'Invalid credentials.',
                'errors' => [
                    'email' => ['Invalid credentials.']
                ]
            ]);
    }

    /**
     * Test that an authenticated user can log out.
     * For this test, we create a fresh user to ensure a unique and controllable token.
     *
     * @return void
     */
    public function test_authenticated_user_can_logout(): void
    {
        $workspace = Workspaces::where('slug', 'tech-solutions')->first();
        if (!$workspace) {
            $this->fail('Workspace "tech-solutions" not found. Ensure WorkspaceSeeder creates it.');
        }

        $password = 'password123';
        $user = User::factory()->create([
            'email' => $this->faker->unique()->safeEmail,
            'password' => Hash::make($password),
            'workspace_id' => $workspace->id,
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => $password,
        ]);

        $token = $loginResponse->json('access_token');

        $response = $this->postJson('/api/logout', [], [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Successfully logged out.'
            ]);
    }

    /**
     * Test that an unauthenticated user cannot log out (without a token or with an invalid token).
     *
     * @return void
     */
    public function test_unauthenticated_user_cannot_logout(): void
    {
        $response = $this->postJson('/api/logout', [], [
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Token not provided.'
            ]);
    }

    /**
     * Test that an authenticated user can access a protected route.
     * It is based on the user 'admin@example.com' created by the UserSeeder.
     *
     * @return void
     */
    public function test_authenticated_user_can_access_protected_route(): void
    {
        $email = 'admin@example.com';
        $password = '12345678';

        $loginResponse = $this->postJson('/api/login', [
            'email' => $email,
            'password' => $password,
        ]);

        $token = $loginResponse->json('access_token');

        $response = $this->getJson('/api/user', [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'name',
                'email',
                'workspace_id',
                'created_at',
                'updated_at'
            ])
            ->assertJson([
                'email' => $email,
            ]);
    }

    /**
     * Test that an unauthenticated user cannot access a protected route.
     *
     * @return void
     */

    public function test_unauthenticated_user_cannot_access_protected_route(): void
    {

        $response = $this->getJson('/api/user', [
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Token not provided.'
            ]);
    }

    /**
     * Test that the login endpoint returns validation errors 
     * when neither email nor password is provided.
     */
    public function test_login_requires_email_and_password(): void
    {
        $response = $this->postJson('/api/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
