<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Translates an English phrase into several locales concurrently.
 * Locales that the service cannot translate are returned as null.
 */
final class MyMemoryTranslationService
{
    private const ENDPOINT = 'https://api.mymemory.translated.net/get';

    /**
     * @param  list<string>  $locales
     * @return array<string, string|null>
     */
    public function translateMany(string $text, array $locales): array
    {
        $results = array_fill_keys($locales, null);
        if ($locales === [] || trim($text) === '') {
            return $results;
        }

        $responses = Http::pool(function (Pool $pool) use ($text, $locales): void {
            foreach ($locales as $locale) {
                $pool->as($locale)
                    ->connectTimeout(5)
                    ->timeout(10)
                    ->get(self::ENDPOINT, [
                        'q' => $text,
                        'langpair' => 'en|'.$this->apiLocale($locale),
                    ]);
            }
        });

        foreach ($locales as $locale) {
            $response = $responses[$locale] ?? null;
            if (! $response instanceof Response || ! $response->successful()) {
                continue;
            }

            $translated = $response->json('responseData.translatedText');
            if (
                (int) $response->json('responseStatus') === 200
                && is_string($translated)
                && trim($translated) !== ''
            ) {
                $results[$locale] = trim(html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
        }

        return $results;
    }

    private function apiLocale(string $locale): string
    {
        return $locale === 'zh' ? 'zh-CN' : $locale;
    }
}
