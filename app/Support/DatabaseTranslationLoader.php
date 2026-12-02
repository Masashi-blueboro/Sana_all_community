<?php

namespace App\Support;

use App\Models\UiTranslation;
use Illuminate\Contracts\Translation\Loader;

/**
 * Adds automatically translated UI strings stored in the database to the
 * JSON translations. Strings committed to resources/lang take precedence.
 */
final class DatabaseTranslationLoader implements Loader
{
    public function __construct(private readonly Loader $files) {}

    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->files->load($locale, $group, $namespace);

        if ($group !== '*' || $namespace !== '*') {
            return $lines;
        }

        return $lines + $this->stored($locale);
    }

    public function addNamespace($namespace, $hint)
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->files->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->files->namespaces();
    }

    /**
     * @return array<string, string>
     */
    private function stored(string $locale): array
    {
        try {
            return UiTranslation::query()
                ->where('locale', $locale)
                ->pluck('translation', 'source')
                ->all();
        } catch (\Throwable) {
            // Before the migration has run, the table does not exist yet.
            return [];
        }
    }
}
