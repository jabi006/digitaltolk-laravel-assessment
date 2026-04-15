<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_show_and_search_translations(): void
    {
        $token = $this->issueToken();

        $createResponse = $this->withToken($token)->postJson('/api/translations', [
            'key' => 'dashboard.title',
            'locale' => 'en',
            'content' => 'Dashboard',
            'tags' => ['web', 'mobile'],
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.key', 'dashboard.title')
            ->assertJsonPath('data.locale', 'en')
            ->assertJsonPath('data.content', 'Dashboard');

        $translationId = $createResponse->json('data.id');

        $this->withToken($token)
            ->getJson("/api/translations/{$translationId}")
            ->assertOk()
            ->assertJsonPath('data.tags.0', 'web');

        $this->withToken($token)
            ->getJson('/api/translations?key=dashboard&tags=web')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.key', 'dashboard.title');
    }

    public function test_can_update_translation_content_and_tags(): void
    {
        $token = $this->issueToken();

        $translation = $this->withToken($token)->postJson('/api/translations', [
            'key' => 'dashboard.subtitle',
            'locale' => 'en',
            'content' => 'Welcome back',
            'tags' => ['web'],
        ])->json('data');

        $response = $this->withToken($token)->putJson('/api/translations/'.$translation['id'], [
            'content' => 'Welcome back again',
            'tags' => ['desktop'],
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.content', 'Welcome back again')
            ->assertJsonPath('data.tags.0', 'desktop');
    }

    public function test_duplicate_key_and_locale_combination_is_rejected(): void
    {
        $token = $this->issueToken();

        $this->withToken($token)->postJson('/api/translations', [
            'key' => 'nav.home',
            'locale' => 'en',
            'content' => 'Home',
            'tags' => ['web'],
        ])->assertCreated();

        $this->withToken($token)->postJson('/api/translations', [
            'key' => 'nav.home',
            'locale' => 'en',
            'content' => 'Homepage',
            'tags' => ['web'],
        ])->assertUnprocessable();
    }

    private function issueToken(): string
    {
        return app(ApiTokenService::class)->issue(User::factory()->create())['access_token'];
    }
}
