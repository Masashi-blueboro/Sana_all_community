<?php

namespace App\Services;

use App\Jobs\TranslateMissingKeyJob;
use App\Support\CategoryTranslator;
use App\Support\LanguageFileWriter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class MissingTranslationService
{
    /**
     * Keeps translation calls from running past PHP's request time limit. Keys
     * not finished within the budget are left unsaved and retried on later requests.
     */
    private const REQUEST_BUDGET_SECONDS = 20.0;

    /** @var array<string, array<string, string>> */
    private array $resolved = [];

    /** @var array<string, bool> */
    private array $scheduled = [];

    private ?float $startedAt = null;

    public function __construct(
        private readonly LanguageFileWriter $languageFiles,
        private readonly CategoryTranslator $translator,
        private readonly MyMemoryTranslationService $fastTranslations,
    ) {}

    private function cacheKey(string $locale, string $key): string
    {
        return 'ui-translation:'.$locale.':'.sha1($key);
    }

    /**
     * Translate a missing JSON translation key and persist it for every locale.
     *
     * The key is used as the English source text because JSON translations use
     * the source phrase itself as their key.
     */
    public function translate(string $key, ?string $locale): ?string
    {
        $key = trim($key);
        $locale = $locale ?: config('app.locale', 'en');

        if ($key === '' || ! $this->shouldTranslate($key)) {
            return null;
        }

        if (isset($this->resolved[$key])) {
            return $this->resolved[$key][$locale] ?? $key;
        }

        // Network translation is slow, so pages render the source text right away
        // and the translations are saved by a queued job.
        if ($this->hasPendingLocales($key)) {
            if (! isset($this->scheduled[$key])) {
                $this->scheduled[$key] = true;
                TranslateMissingKeyJob::dispatch($key);
            }

            return $this->cachedTranslation($key, $locale);
        }

        return $this->persistTranslations($key, $locale);
    }

    /**
     * Called from TranslateMissingKeyJob. Each job gets a fresh time budget,
     * because this service instance lives for the whole worker process.
     */
    public function persistMissingKey(string $key): void
    {
        $this->startedAt = null;
        $this->persistTranslations($key, 'en');
    }

    private function hasPendingLocales(string $key): bool
    {
        foreach (array_keys(config('app.supported_locales', [])) as $targetLocale) {
            if ($targetLocale !== 'en' && ! Cache::has($this->cacheKey($targetLocale, $key))) {
                return true;
            }
        }

        return false;
    }

    private function cachedTranslation(string $key, string $locale): string
    {
        if ($locale === 'en') {
            return $key;
        }

        $cached = Cache::get($this->cacheKey($locale, $key));

        return is_string($cached) && trim($cached) !== '' ? $cached : $key;
    }

    private function persistTranslations(string $key, string $locale): ?string
    {
        $translations = ['en' => $key];

        $pending = [];
        foreach (array_keys(config('app.supported_locales', [])) as $targetLocale) {
            if ($targetLocale !== 'en' && ! Cache::has($this->cacheKey($targetLocale, $key))) {
                $pending[] = $targetLocale;
            }
        }
        $fast = $this->fastTranslations->translateMany($key, $pending);

        foreach (array_keys(config('app.supported_locales', [])) as $targetLocale) {
            if ($targetLocale === 'en') {
                continue;
            }

            $cacheKey = $this->cacheKey($targetLocale, $key);

            if (Cache::has($cacheKey)) {
                $translation = Cache::get($cacheKey);
            } else {
                $translation = $fast[$targetLocale] ?? null;

                if ($translation === null) {
                    if ($this->budgetExceeded()) {
                        return $key;
                    }

                    try {
                        $translation = $this->translator->translate($key, $targetLocale);
                    } catch (\Throwable $exception) {
                        Log::warning('Automatic translation failed', [
                            'key' => $key,
                            'target' => $targetLocale,
                            'error' => $exception->getMessage(),
                        ]);
                        $translation = null;
                    }
                }

                Cache::put($cacheKey, $translation ?? '', now()->addDays(7));
            }

            if ($translation === null || trim($translation) === '') {
                Log::warning('Automatic translation unavailable', [
                    'key' => $key,
                    'target' => $targetLocale,
                ]);
                $translation = $key;
            }

            $translations[$targetLocale] = $translation;
        }

        try {
            $this->languageFiles->addMissingKey($key, $translations);
        } catch (\Throwable $exception) {
            Log::warning('Unable to persist automatic translation', [
                'key' => $key,
                'error' => $exception->getMessage(),
            ]);
        }

        $this->resolved[$key] = $translations;

        return $translations[$locale] ?? $key;
    }

    /**
     * Persist an externally translated English phrase in every locale file.
     * Existing keys remain unchanged.
     */
    public function persistExternalTranslation(
        string $englishText,
        string $targetLocale,
        string $translatedText,
    ): void {
        $englishText = trim($englishText);
        $targetLocale = strtolower(trim($targetLocale));
        $translatedText = trim($translatedText);

        if (
            $englishText === ''
            || $translatedText === ''
            || $targetLocale === 'en'
            || ! array_key_exists($targetLocale, config('app.supported_locales', []))
        ) {
            return;
        }

        $translations = [
            'en' => $englishText,
            $targetLocale => $translatedText,
        ];

        foreach (array_keys(config('app.supported_locales', [])) as $locale) {
            if ($locale === 'en' || $locale === $targetLocale) {
                continue;
            }

            try {
                $translation = $this->translator->translate($englishText, $locale);
            } catch (\Throwable $exception) {
                Log::warning('Automatic translation failed while saving external translation', [
                    'key' => $englishText,
                    'target' => $locale,
                    'error' => $exception->getMessage(),
                ]);
                $translation = null;
            }

            $translations[$locale] = is_string($translation) && trim($translation) !== ''
                ? trim($translation)
                : $englishText;
        }

        try {
            $this->languageFiles->addMissingKey($englishText, $translations);
        } catch (\Throwable $exception) {
            Log::warning('Unable to persist external translation', [
                'key' => $englishText,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function budgetExceeded(): bool
    {
        $this->startedAt ??= microtime(true);

        return microtime(true) - $this->startedAt > self::REQUEST_BUDGET_SECONDS;
    }

    private function shouldTranslate(string $key): bool
    {
        // Translation keys for PHP groups and package namespaces are not JSON
        // UI phrases and should keep Laravel's normal missing-key behavior.
        return ! preg_match('/[^\x00-\x7F]/', $key)
            && ! str_contains($key, '::')
            && ! str_starts_with($key, 'validation.')
            && ! str_starts_with($key, 'passwords.')
            && ! str_starts_with($key, 'pagination.');
    }
}
