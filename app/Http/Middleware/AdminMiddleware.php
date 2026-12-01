<?php

namespace App\Http\Middleware;

use App\Services\LibreTranslateService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function __construct(private readonly LibreTranslateService $translator)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->user()->role !== 'admin') {
            abort(403);
        }

        $search = trim((string) $request->query('search', ''));
        $locale = strtolower((string) app()->getLocale());
        if ($search !== '' && $locale !== 'en') {
            $translated = $this->translator->translate($search, 'en', $locale);
            if (is_string($translated) && trim($translated) !== '') {
                $request->merge(['search' => trim($translated)]);
            }
        }

        return $next($request);
    }
}