<?php

namespace App\Console\Commands;

use App\Models\Locale;
use App\Models\Tag;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

#[Signature('translations:seed-bulk {count=120000} {--chunk=1000} {--locales=en,fr,es} {--tags=mobile,desktop,web}')]
#[Description('Populate the database with a large translation dataset for performance testing.')]
class SeedTranslationsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $targetTranslationCount = max(1, (int) $this->argument('count'));
        $chunkSize = max(100, (int) $this->option('chunk'));
        $localeCodes = $this->csvOption('locales');
        $tagNames = $this->csvOption('tags');
        $startingOffset = (int) DB::table('translation_keys')->count();

        if ($localeCodes->isEmpty()) {
            $this->error('At least one locale is required.');

            return self::FAILURE;
        }

        $localeIds = $localeCodes->mapWithKeys(function (string $code): array {
            $locale = Locale::query()->firstOrCreate([
                'code' => strtolower($code),
            ], [
                'name' => strtoupper($code),
            ]);

            return [$locale->code => $locale->getKey()];
        });

        $tagIds = $tagNames->map(function (string $name): int {
            return Tag::query()->firstOrCreate(['name' => strtolower($name)])->getKey();
        })->values();

        $keysToCreate = (int) ceil($targetTranslationCount / $localeIds->count());
        $progressBar = $this->output->createProgressBar($keysToCreate);
        $progressBar->start();

        for ($offset = 0; $offset < $keysToCreate; $offset += $chunkSize) {
            $currentChunkSize = min($chunkSize, $keysToCreate - $offset);
            $timestamp = now();
            $keyRows = [];

            for ($index = 0; $index < $currentChunkSize; $index++) {
                $sequence = $startingOffset + $offset + $index + 1;
                $keyRows[] = [
                    'key' => sprintf('bulk.translation.%06d', $sequence),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            DB::transaction(function () use ($keyRows, $localeIds, $tagIds, $timestamp): void {
                DB::table('translation_keys')->insert($keyRows);

                $insertedKeys = DB::table('translation_keys')
                    ->whereIn('key', array_column($keyRows, 'key'))
                    ->get(['id', 'key']);

                $translationRows = [];
                $pivotRows = [];

                foreach ($insertedKeys as $key) {
                    foreach ($localeIds as $localeCode => $localeId) {
                        $translationRows[] = [
                            'translation_key_id' => $key->id,
                            'locale_id' => $localeId,
                            'content' => sprintf('[%s] Translation content for %s', $localeCode, $key->key),
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                    }

                    if ($tagIds->isNotEmpty()) {
                        $selectedTagIds = $tagIds
                            ->filter(static fn (int $tagId, int $index): bool => (($key->id + $index) % 2) === 0)
                            ->take(2);

                        if ($selectedTagIds->isEmpty()) {
                            $selectedTagIds = collect([$tagIds->first()]);
                        }

                        foreach ($selectedTagIds as $tagId) {
                            $pivotRows[] = [
                                'translation_key_id' => $key->id,
                                'tag_id' => $tagId,
                                'created_at' => $timestamp,
                                'updated_at' => $timestamp,
                            ];
                        }
                    }
                }

                DB::table('translations')->insert($translationRows);

                if ($pivotRows !== []) {
                    DB::table('translation_key_tag')->insert($pivotRows);
                }
            });

            $progressBar->advance($currentChunkSize);
        }

        $progressBar->finish();
        $this->newLine(2);
        Cache::forever(
            'translations.version',
            ((int) Cache::get('translations.version', 0)) + 1
        );
        $this->info(sprintf(
            'Seeded %d translation keys and %d+ translation rows.',
            $keysToCreate,
            $keysToCreate * $localeIds->count(),
        ));

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, string>
     */
    private function csvOption(string $option): Collection
    {
        return collect(explode(',', (string) $this->option($option)))
            ->map(static fn (string $value): string => trim($value))
            ->filter()
            ->values();
    }
}
