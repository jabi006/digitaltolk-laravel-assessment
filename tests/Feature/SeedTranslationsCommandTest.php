<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeedTranslationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_seed_command_populates_expected_tables(): void
    {
        $this->artisan('translations:seed-bulk', [
            'count' => 12,
            '--chunk' => 3,
            '--locales' => 'en,fr',
            '--tags' => 'web,mobile',
        ])->assertExitCode(0);

        self::assertSame(6, DB::table('translation_keys')->count());
        self::assertSame(12, DB::table('translations')->count());
        self::assertSame(2, DB::table('tags')->count());
        self::assertGreaterThan(0, DB::table('translation_key_tag')->count());
    }
}
