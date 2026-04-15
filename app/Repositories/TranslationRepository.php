<?php

namespace App\Repositories;

use App\Models\Translation;
use App\Models\TranslationKey;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class TranslationRepository
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Translation>
     */
    public function search(array $filters): LengthAwarePaginator
    {
        $query = Translation::query()
            ->select('translations.*')
            ->with(['locale:id,code', 'translationKey:id,key', 'translationKey.tags:id,name'])
            ->join('translation_keys', 'translation_keys.id', '=', 'translations.translation_key_id')
            ->join('locales', 'locales.id', '=', 'translations.locale_id');

        $this->applyKeyFilter($query, $filters['key'] ?? null);
        $this->applyContentFilter($query, $filters['content'] ?? null);
        $this->applyLocaleFilter($query, $filters['locale'] ?? null);
        $this->applyTagFilter($query, $filters['tags'] ?? []);

        return $query
            ->orderBy('translation_keys.key')
            ->orderBy('locales.code')
            ->paginate((int) ($filters['per_page'] ?? 25))
            ->withQueryString();
    }

    /**
     * @param  array<int, string>  $tags
     * @return array<string, string>
     */
    public function export(string $localeCode, array $tags): array
    {
        $query = Translation::query()
            ->join('translation_keys', 'translation_keys.id', '=', 'translations.translation_key_id')
            ->join('locales', 'locales.id', '=', 'translations.locale_id')
            ->where('locales.code', $localeCode)
            ->orderBy('translation_keys.key');

        $this->applyTagFilter($query, $tags);

        return $query->pluck('translations.content', 'translation_keys.key')->all();
    }

    /**
     * @return array{fingerprint: string, last_modified: string|null}
     */
    public function exportFingerprint(): array
    {
        $latestTranslation = Translation::query()->max('updated_at');
        $latestKey = TranslationKey::query()->max('updated_at');
        $lastModified = collect([$latestTranslation, $latestKey])
            ->filter()
            ->sort()
            ->last();

        return [
            'fingerprint' => hash('sha256', implode('|', [$latestTranslation ?? '0', $latestKey ?? '0'])),
            'last_modified' => $lastModified,
        ];
    }

    private function applyKeyFilter(Builder $query, ?string $key): void
    {
        if ($key === null || $key === '') {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            $query->whereRaw('MATCH(translation_keys.`key`) AGAINST (? IN BOOLEAN MODE)', [$key.'*']);

            return;
        }

        $query->where('translation_keys.key', 'like', '%'.$key.'%');
    }

    private function applyContentFilter(Builder $query, ?string $content): void
    {
        if ($content === null || $content === '') {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            $query->whereRaw('MATCH(translations.content) AGAINST (? IN BOOLEAN MODE)', [$content.'*']);

            return;
        }

        $query->where('translations.content', 'like', '%'.$content.'%');
    }

    private function applyLocaleFilter(Builder $query, ?string $locale): void
    {
        if ($locale === null || $locale === '') {
            return;
        }

        $query->where('locales.code', $locale);
    }

    /**
     * @param  array<int, string>  $tags
     */
    private function applyTagFilter(Builder $query, array $tags): void
    {
        if ($tags === []) {
            return;
        }

        $query->whereIn('translations.translation_key_id', function ($subQuery) use ($tags): void {
            $subQuery
                ->select('translation_key_tag.translation_key_id')
                ->from('translation_key_tag')
                ->join('tags', 'tags.id', '=', 'translation_key_tag.tag_id')
                ->whereIn('tags.name', $tags)
                ->groupBy('translation_key_tag.translation_key_id')
                ->havingRaw('COUNT(DISTINCT tags.id) = ?', [count($tags)]);
        });
    }
}
