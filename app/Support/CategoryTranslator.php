<?php

namespace App\Support;

use App\Services\TranslationService;

final class CategoryTranslator
{
    /**
     * Translates an English word into the target locale using configured providers.
     * Returns null when no service is configured or the request fails.
     */
    public function translate(string $text, string $targetLocale, string $sourceLocale = 'en'): ?string
    {
        $translated = app(TranslationService::class)->translate($text, $targetLocale, $sourceLocale);

        $translated = $translated ? trim($translated) : '';
        if (
            $translated !== ''
            && strtolower($targetLocale) !== strtolower($sourceLocale)
            && mb_strtolower(trim($text), 'UTF-8') === mb_strtolower($translated, 'UTF-8')
        ) {
            $translated = '';
        }

        if ($translated !== '' && ! $this->isValidForLocale($translated, $targetLocale)) {
            $translated = '';
        }

        return $translated !== '' && $this->isValidForLocale($translated, $targetLocale)
            ? $translated
            : null;
    }

    public function isValidForLocale(string $text, string $locale): bool
    {
        $text = trim($text);
        if ($text === '') {
            return false;
        }

        return match (strtolower($locale)) {
            'ja' => (bool) preg_match('/[\p{Han}\p{Hiragana}\p{Katakana}]/u', $text),
            'zh' => (bool) preg_match('/\p{Han}/u', $text),
            'ko' => (bool) preg_match('/\p{Hangul}/u', $text),
            'ru' => (bool) preg_match('/\p{Cyrillic}/u', $text),
            'ar' => (bool) preg_match('/\p{Arabic}/u', $text),
            'th' => (bool) preg_match('/\p{Thai}/u', $text),
            default => ! preg_match('/[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}\p{Cyrillic}\p{Arabic}\p{Thai}]/u', $text),
        };
    }
}
