<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Auth\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_issues_and_resolves_valid_tokens(): void
    {
        $service = app(ApiTokenService::class);
        $user = User::factory()->create();

        $issuedToken = $service->issue($user);
        $token = $service->findValidToken($issuedToken['access_token']);

        self::assertNotNull($token);
        self::assertSame($user->getKey(), $token->user->getKey());
    }

    public function test_it_rejects_invalid_tokens(): void
    {
        $service = app(ApiTokenService::class);

        self::assertNull($service->findValidToken('not-a-real-token'));
    }
}
