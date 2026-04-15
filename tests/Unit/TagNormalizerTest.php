<?php

namespace Tests\Unit;

use App\Support\TagNormalizer;
use PHPUnit\Framework\TestCase;

class TagNormalizerTest extends TestCase
{
    public function test_it_normalizes_and_deduplicates_tags(): void
    {
        self::assertSame(
            ['web', 'mobile'],
            TagNormalizer::normalize([' Web ', 'mobile', 'WEB', ''])
        );
    }

    public function test_it_accepts_comma_separated_tag_strings(): void
    {
        self::assertSame(
            ['desktop', 'web'],
            TagNormalizer::normalize('Desktop, web,desktop')
        );
    }
}
