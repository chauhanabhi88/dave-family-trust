<?php

namespace Modules\Website\Services;

use Illuminate\Support\Facades\Cache;
use Modules\Website\Models\VisitorSession;
use Throwable;

/**
 * How many sessions viewed a page in the last few minutes, cached for 30 seconds so a busy
 * site runs one count query at most every half minute.
 */
class VisitorCounter
{
    public const CACHE_KEY = 'website.visitors.online';

    public function online(): int
    {
        return (int) Cache::remember(self::CACHE_KEY, 30, function () {
            try {
                $minutes = max(1, (int) settings('website', 'online_window_minutes', config('website.online_window_minutes_default')));

                return VisitorSession::where('last_seen_at', '>=', now()->subMinutes($minutes))->count();
            } catch (Throwable) {
                return 0;
            }
        });
    }
}
