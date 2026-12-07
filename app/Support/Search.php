<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Community;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared search rules for every search bar on the site
 * - Ignore surrounding whitespace and limit the query to 100 characters.
 * - Require all space-separated terms to match (baseball cebu → both terms).
 * - Search case-insensitively using partial matches.
 * - Find categories by their display names in any language (for example, sports).
 */
class Search
{
    public const MAX_LENGTH = 100;

    private const MAX_WORDS = 5;

    /**
     * Split a search query into words (return an empty array for an empty query)
     */
    public static function words(?string $keyword): array
    {
        $keyword = mb_substr(trim((string) $keyword), 0, self::MAX_LENGTH);
        if ($keyword === '') {
            return [];
        }

        $words = preg_split('/\s+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice(array_values(array_unique($words)), 0, self::MAX_WORDS);
    }

    /**
     * Add conditions for each word. $perWord should check whether a field contains that word (join fields with orWhere).
     *
     * @param  callable(Builder $query, string $like, string $word): void  $perWord
     */
    public static function apply(Builder $query, ?string $keyword, callable $perWord): Builder
    {
        foreach (self::words($keyword) as $word) {
            $like = '%'.$word.'%';
            $query->where(fn (Builder $query) => $perWord($query, $like, $word));
        }

        return $query;
    }

    /**
     * IDs of event categories in the categories table whose display name in any language contains the word
     */
    public static function categoryIds(string $word): array
    {
        $needle = mb_strtolower($word);
        $like = '%'.$word.'%';

        // Search database names and translations
        $ids = Category::query()
            ->where('name', 'like', $like)
            ->orWhereHas('translations', fn ($query) => $query->where('field', 'name')->where('translated_text', 'like', $like))
            ->pluck('id');

        // Also search translations defined in code (for example, the localized label for Events)
        $fromNames = Category::query()
            ->get(['id', 'name'])
            ->filter(fn (Category $category) => self::anyLocaleContains($category->name, $needle))
            ->pluck('id');

        return $ids->merge($fromNames)->unique()->values()->all();
    }

    /**
     * Community category values (stored in English) whose display name in any language contains the word
     */
    public static function communityCategories(string $word): array
    {
        $needle = mb_strtolower($word);

        return Community::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->filter(fn (string $category) => self::anyLocaleContains($category, $needle, Community::localizedCategoryNames($category)))
            ->values()
            ->all();
    }

    private static function anyLocaleContains(string $name, string $needle, array $extraNames = []): bool
    {
        $names = [$name, ...$extraNames];
        foreach (array_keys(config('app.supported_locales', ['en' => 'English'])) as $locale) {
            $names[] = Category::localizeName($name, $locale);
            $names[] = __($name, [], $locale);
        }

        foreach ($names as $candidate) {
            if (is_string($candidate) && $candidate !== '' && str_contains(mb_strtolower($candidate), $needle)) {
                return true;
            }
        }

        return false;
    }
}
