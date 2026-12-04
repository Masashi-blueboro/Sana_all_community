<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackUserPresence
{
    public const TTL_MINUTES = 5;

    public static function cacheKey(int $userId): string
    {
        return 'user-presence:'.$userId;
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($userId = $request->user()?->getKey()) {
            Cache::put(self::cacheKey((int) $userId), now()->getTimestamp(), now()->addMinutes(self::TTL_MINUTES));
        }

        return $next($request);
    }
}
