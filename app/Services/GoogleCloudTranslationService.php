<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class GoogleCloudTranslationService
{
    private const ENDPOINT = 'https://translation.googleapis.com/language/translate/v2';

    public function translate(string $text, string $targetLang, string $sourceLang = 'en'): ?string
    {
        $apiKey = config('services.google_cloud_translation.api_key');
        if (! is_string($apiKey) || trim($apiKey) === '') {
            return null;
        }

        $payload = [
            'q' => $text,
            'target' => $this->apiLocale($targetLang),
            'format' => 'text',
        ];

        if (strtolower($sourceLang) !== 'auto') {
            $payload['source'] = $this->apiLocale($sourceLang);
        }

        try {
            $response = Http::withHeaders(['X-Goog-Api-Key' => trim($apiKey)])
                ->connectTimeout(5)
                ->timeout(15)
                ->acceptJson()
                ->post(self::ENDPOINT, $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Google Cloud Translation connection failed.', [
                'exception' => $exception::class,
                'target_language' => $targetLang,
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Google Cloud Translation request failed.', [
                'status' => $response->status(),
                'target_language' => $targetLang,
            ]);

            return null;
        }

        $translated = $response->json('data.translations.0.translatedText');
        if (! is_string($translated) || trim($translated) === '') {
            Log::warning('Google Cloud Translation returned an invalid response.', [
                'target_language' => $targetLang,
            ]);

            return null;
        }

        return trim(html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function apiLocale(string $locale): string
    {
        return strtolower($locale) === 'zh' ? 'zh-CN' : strtolower($locale);
    }
}
