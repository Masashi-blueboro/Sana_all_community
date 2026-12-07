<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackUserPresence
{
    public const TTL_MINUTES = 5;

    private const REFRESH_INTERVAL_SECONDS = 60;

    public static function cacheKey(int $userId): string
    {
        return 'user-presence:'.$userId;
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($userId = $request->user()?->getKey()) {
            $userId = (int) $userId;
            $refreshKey = self::cacheKey($userId).':refresh';

            if (Cache::add($refreshKey, true, now()->addSeconds(self::REFRESH_INTERVAL_SECONDS))) {
                Cache::put(self::cacheKey($userId), now()->getTimestamp(), now()->addMinutes(self::TTL_MINUTES));
            }
        }

        return $next($request);
    }
}
