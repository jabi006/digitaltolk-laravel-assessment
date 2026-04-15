<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TagNormalizer
{
    /**
     * @param  array<int, string>|string|null  $tags
     * @return array<int, string>
     */
    public static function normalize(array|string|null $tags): array
    {
        if (is_string($tags)) {
            $tags = explode(',', $tags);
        }

        return Collection::wrap($tags)
            ->map(static fn (mixed $tag): string => Str::lower(trim((string) $tag)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
