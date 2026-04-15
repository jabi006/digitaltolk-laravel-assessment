<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_issue_a_bearer_token(): void
    {
        User::factory()->create([
            'email' => 'translator@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        $response = $this->postJson('/api/auth/token', [
            'email' => 'translator@example.com',
            'password' => 'secret-password',
            'token_name' => 'feature-suite',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['access_token', 'expires_at']);
    }

    public function test_protected_endpoints_require_a_valid_token(): void
    {
        $this->getJson('/api/translations')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Missing bearer token.');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = app(ApiTokenService::class)->issue($user)['access_token'];

        $this->withToken($token)
            ->deleteJson('/api/auth/token')
            ->assertNoContent();

        $this->withToken($token)
            ->getJson('/api/translations')
            ->assertUnauthorized();
    }
}
