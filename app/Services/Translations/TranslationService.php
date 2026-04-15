<?php

namespace App\Services\Translations;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\TranslationKey;
use App\Support\TagNormalizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TranslationService
{
    /**
     * @param  array{key: string, locale: string, content: string, tags?: array<int, string>|string|null}  $payload
     */
    public function create(array $payload): Translation
    {
        $translation = DB::transaction(function () use ($payload): Translation {
            $translationKey = $this->resolveTranslationKey($payload['key']);
            $locale = $this->resolveLocale($payload['locale']);

            $alreadyExists = Translation::query()
                ->where('translation_key_id', $translationKey->getKey())
                ->where('locale_id', $locale->getKey())
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages([
                    'key' => ['A translation already exists for this key and locale combination.'],
                ]);
            }

            $this->syncTags($translationKey, $payload['tags'] ?? null);

            /** @var Translation $translation */
            $translation = Translation::query()->create([
                'translation_key_id' => $translationKey->getKey(),
                'locale_id' => $locale->getKey(),
                'content' => $payload['content'],
            ]);

            return $translation->load(['locale', 'translationKey.tags']);
        });

        $this->bumpExportVersion();

        return $translation;
    }

    /**
     * @param  array{key?: string, locale?: string, content?: string, tags?: array<int, string>|string|null}  $payload
     */
    public function update(Translation $translation, array $payload): Translation
    {
        $updatedTranslation = DB::transaction(function () use ($translation, $payload): Translation {
            $translation->loadMissing(['locale', 'translationKey.tags']);

            $translationKey = isset($payload['key'])
                ? $this->resolveTranslationKey($payload['key'])
                : $translation->translationKey;

            $locale = isset($payload['locale'])
                ? $this->resolveLocale($payload['locale'])
                : $translation->locale;

            $duplicateExists = Translation::query()
                ->where('translation_key_id', $translationKey->getKey())
                ->where('locale_id', $locale->getKey())
                ->whereKeyNot($translation->getKey())
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'key' => ['A translation already exists for this key and locale combination.'],
                ]);
            }

            if (array_key_exists('tags', $payload)) {
                $this->syncTags($translationKey, $payload['tags']);
            }

            $translation->fill([
                'translation_key_id' => $translationKey->getKey(),
                'locale_id' => $locale->getKey(),
                'content' => $payload['content'] ?? $translation->content,
            ]);
            $translation->save();

            return $translation->load(['locale', 'translationKey.tags']);
        });

        $this->bumpExportVersion();

        return $updatedTranslation;
    }

    private function resolveLocale(string $code): Locale
    {
        $normalizedCode = Str::lower(trim($code));

        return Locale::query()->firstOrCreate(
            ['code' => $normalizedCode],
            ['name' => Str::upper($normalizedCode)]
        );
    }

    private function resolveTranslationKey(string $key): TranslationKey
    {
        return TranslationKey::query()->firstOrCreate([
            'key' => trim($key),
        ]);
    }

    /**
     * @param  array<int, string>|string|null  $tags
     */
    private function syncTags(TranslationKey $translationKey, array|string|null $tags): void
    {
        $normalizedTags = TagNormalizer::normalize($tags);

        $tagIds = collect($normalizedTags)
            ->map(static fn (string $tagName): int => Tag::query()->firstOrCreate(['name' => $tagName])->getKey())
            ->all();

        $translationKey->tags()->sync($tagIds);
        $translationKey->touch();
    }

    private function bumpExportVersion(): void
    {
        Cache::forever(
            'translations.version',
            ((int) Cache::get('translations.version', 0)) + 1
        );
    }
}
