<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Version stamp for cached product index pages; bumping it invalidates them all.
 */
class ProductCache
{
    private const VERSION_KEY = 'products:index:version';

    public static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 0);
    }

    public static function bump(): void
    {
        // The database driver returns false instead of creating a missing key.
        if (Cache::increment(self::VERSION_KEY) === false) {
            Cache::forever(self::VERSION_KEY, 1);
        }
    }
}
