<?php

namespace App\Services\Translations;

use App\Repositories\TranslationRepository;
use Illuminate\Support\Facades\Cache;

class TranslationExportService
{
    public function __construct(
        private readonly TranslationRepository $translationRepository,
    ) {}

    /**
     * @param  array<int, string>  $tags
     * @return array{body: string, etag: string, last_modified: string|null}
     */
    public function export(string $localeCode, array $tags): array
    {
        $fingerprint = $this->translationRepository->exportFingerprint();
        $version = (int) Cache::get('translations.version', 1);
        $etag = hash('sha256', implode('|', [$localeCode, implode(',', $tags), $fingerprint['fingerprint'], $version]));
        $cacheKey = sprintf('translations.export.%s.%s', $localeCode, $etag);

        $body = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($localeCode, $tags, $etag): string {
            $translations = $this->translationRepository->export($localeCode, $tags);

            return (string) json_encode([
                'locale' => $localeCode,
                'tags' => $tags,
                'checksum' => $etag,
                'translations' => $translations,
            ], JSON_THROW_ON_ERROR);
        });

        return [
            'body' => $body,
            'etag' => $etag,
            'last_modified' => $fingerprint['last_modified'],
        ];
    }
}
