<?php

namespace App\Services;

final class TranslationService
{
    public function __construct(
        private readonly GoogleCloudTranslationService $googleCloud,
        private readonly MyMemoryTranslationService $myMemory,
    ) {}

    public function translate(string $text, string $targetLang, string $sourceLang = 'en'): ?string
    {
        if (trim($text) === '') {
            return '';
        }

        $translated = $this->googleCloud->translate($text, $targetLang, $sourceLang);
        if ($this->isUsableTranslation($text, $translated)) {
            return trim($translated);
        }

        $translated = $this->myMemory->translate($text, $targetLang, $sourceLang);

        return $this->isUsableTranslation($text, $translated) ? trim($translated) : null;
    }

    private function isUsableTranslation(string $source, ?string $translated): bool
    {
        if (! is_string($translated) || trim($translated) === '') {
            return false;
        }

        $normalize = static fn (string $value): string => mb_strtolower(
            trim(preg_replace('/\s+/u', ' ', $value)),
            'UTF-8',
        );

        return $normalize($source) !== $normalize($translated);
    }
}
