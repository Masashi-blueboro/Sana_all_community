<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Stichoza\GoogleTranslate\GoogleTranslate;

class LibreTranslateService
{
    public function translate(string $text, string $targetLang, string $sourceLang = 'en'): ?string
    {
        if (trim($text) === '') {
            return '';
        }

        $googleEnabled = filter_var(
            config('services.google_translate.enabled', true),
            FILTER_VALIDATE_BOOLEAN,
        );

        $translated = $this->translateWithLibreTranslate($text, $targetLang, $sourceLang);
        if (
            $translated !== null
            && ! $this->isUntranslatedText($text, $translated)
        ) {
            return $translated;
        }

        if ($googleEnabled) {
            $googleTranslated = $this->translateWithGoogleFallback($text, $targetLang, $sourceLang);
            if ($googleTranslated !== null && ! $this->isUntranslatedText($text, $googleTranslated)) {
                return $googleTranslated;
            }
        }

        $myMemoryTranslated = $this->translateWithMyMemory($text, $targetLang, $sourceLang);

        return $myMemoryTranslated !== null && ! $this->isUntranslatedText($text, $myMemoryTranslated)
            ? $myMemoryTranslated
            : null;
    }

    private function translateWithMyMemory(string $text, string $targetLang, string $sourceLang): ?string
    {
        $source = strtolower($sourceLang) === 'auto' ? 'Autodetect' : strtolower($sourceLang);
        $target = strtolower($targetLang) === 'zh' ? 'zh-CN' : strtolower($targetLang);

        try {
            $response = Http::connectTimeout(5)
                ->timeout(10)
                ->get('https://api.mymemory.translated.net/get', [
                    'q' => $text,
                    'langpair' => "{$source}|{$target}",
                ]);

            $translated = $response->json('responseData.translatedText');
            if ($response->successful() && (int) $response->json('responseStatus') === 200
                && is_string($translated) && trim($translated) !== '') {
                return trim(html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
        } catch (\Throwable $e) {
            Log::warning('MyMemory translation failed: ' . $e->getMessage());
        }

        return null;
    }

    private function translateWithLibreTranslate(string $text, string $targetLang, string $sourceLang): ?string
    {
        $configuredUrl = config('services.libretranslate.url');
        if (! is_string($configuredUrl) || trim($configuredUrl) === '') {
            return null;
        }

        $baseUrl = rtrim($configuredUrl, '/');
        $apiKey  = config('services.libretranslate.key');

        if (empty($apiKey) && str_contains($baseUrl, 'libretranslate.com')) {
            // The public LibreTranslate instance rejects keyless requests.
            return null;
        }

        $sourceLang = $this->resolveSourceLanguage($text, $sourceLang, $baseUrl, $apiKey);
        if ($sourceLang === null) {
            return null;
        }

        $payload = [
            'q'      => $text,
            'source' => $sourceLang,
            'target' => $targetLang,
            'format' => 'text',
        ];

        if (!empty($apiKey)) {
            $payload['api_key'] = $apiKey;
        }

        try {
            $response = Http::connectTimeout(5)
                ->timeout(15)
                ->acceptJson()
                ->post("{$baseUrl}/translate", $payload);

            if ($response->successful()) {
                return $response->json('translatedText');
            }

            Log::warning('LibreTranslate API error', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::error('LibreTranslate connection failed: ' . $e->getMessage());
        }

        return null;
    }

    private function resolveSourceLanguage(
        string $text,
        string $sourceLang,
        string $baseUrl,
        mixed $apiKey,
    ): ?string {
        if (strtolower($sourceLang) !== 'auto') {
            return strtolower($sourceLang);
        }

        $payload = ['q' => $text];
        if (! empty($apiKey)) {
            $payload['api_key'] = $apiKey;
        }

        try {
            $response = Http::connectTimeout(5)
                ->timeout(10)
                ->acceptJson()
                ->post("{$baseUrl}/detect", $payload);

            $detected = $response->json();
            $language = is_array($detected) ? ($detected[0]['language'] ?? null) : null;
            if ($response->successful() && is_string($language) && preg_match('/^[a-z]{2,3}$/i', $language)) {
                return strtolower($language);
            }

            Log::warning('LibreTranslate language detection failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('LibreTranslate language detection connection failed: ' . $e->getMessage());
        }

        return null;
    }

    private function isUntranslatedText(string $source, string $translated): bool
    {
        $normalize = static fn (string $value): string => mb_strtolower(
            trim(preg_replace('/\s+/u', ' ', $value)),
            'UTF-8',
        );

        return $normalize($source) === $normalize($translated);
    }

    public function translateWithGoogleFallback(
        string $text,
        string $targetLang,
        string $sourceLang = 'en',
    ): ?string
    {
        $targetLang = match (strtolower($targetLang)) {
            'zh' => 'zh-CN',
            default => strtolower($targetLang),
        };
        $sourceLang = strtolower($sourceLang);

        $verifyAttempts = [true, false];
        $attempt = 0;
        foreach ($verifyAttempts as $verify) {
            $attempt++;
            try {
                $tr = new GoogleTranslate(
                    $targetLang,
                    $sourceLang,
                    [
                        'timeout' => 15,
                        'connect_timeout' => 10,
                        'verify' => $verify,
                        'headers' => [
                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                            'Accept' => 'application/json,text/plain,*/*',
                        ],
                    ],
                );
                $translated = $tr->translate($text);
                if (is_string($translated) && trim($translated) !== '') {
                    return $translated;
                }
            } catch (\Throwable $e) {
                Log::warning('Google translation fallback attempt failed', [
                    'attempt' => $attempt,
                    'source' => $sourceLang,
                    'target' => $targetLang,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return null;
    }
}
