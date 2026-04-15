<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\ApiTokenService;
use App\Services\Translations\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_returns_current_translations_and_supports_etags(): void
    {
        $token = $this->issueToken();
        $service = app(TranslationService::class);

        $translation = $service->create([
            'key' => 'checkout.title',
            'locale' => 'en',
            'content' => 'Checkout',
            'tags' => ['web'],
        ]);

        $service->create([
            'key' => 'checkout.title',
            'locale' => 'fr',
            'content' => 'Paiement',
            'tags' => ['web'],
        ]);

        $initialResponse = $this->withToken($token)
            ->getJson('/api/translations/export/en?tags=web');

        $initialResponse
            ->assertOk()
            ->assertJsonPath('locale', 'en');

        self::assertSame('Checkout', $initialResponse->json('translations')['checkout.title']);

        $etag = $initialResponse->headers->get('ETag');

        $this->withToken($token)
            ->getJson('/api/translations/export/en?tags=web', ['If-None-Match' => $etag])
            ->assertStatus(304);

        app(TranslationService::class)->update($translation, [
            'content' => 'Secure Checkout',
            'tags' => ['web'],
        ]);

        $updatedResponse = $this->withToken($token)
            ->getJson('/api/translations/export/en?tags=web');

        $updatedResponse->assertOk();

        self::assertSame('Secure Checkout', $updatedResponse->json('translations')['checkout.title']);

        self::assertNotSame($etag, $updatedResponse->headers->get('ETag'));
    }

    public function test_export_performance_stays_under_five_hundred_milliseconds_for_seeded_data(): void
    {
        $token = $this->issueToken();

        $this->artisan('translations:seed-bulk', [
            'count' => 3000,
            '--chunk' => 500,
            '--locales' => 'en,fr,es',
            '--tags' => 'web,mobile',
        ])->assertExitCode(0);

        $start = microtime(true);

        $response = $this->withToken($token)
            ->getJson('/api/translations/export/en?tags=web');

        $durationMs = (microtime(true) - $start) * 1000;

        $response->assertOk();
        self::assertLessThan(500, $durationMs, 'Expected export endpoint to complete under 500ms.');
    }

    private function issueToken(): string
    {
        return app(ApiTokenService::class)->issue(User::factory()->create())['access_token'];
    }
}
