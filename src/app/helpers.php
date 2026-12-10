<?php

namespace HulkApps\AppManager\app;


use Illuminate\Support\Facades\Cache;

if (! function_exists('appManagerCacheData')) {
    /** @param int|null $ttl seconds; null keeps the entry until the cache is burst */
    function appManagerCacheData($key, $callback, $ttl = null)
    {
        $cacheDriver = config('app-manager.cache_driver');

        if ($ttl === null) {
            return ($cacheDriver === 'file')
                ? Cache::rememberForever($key, $callback)
                : Cache::tags('app-manager')->rememberForever($key, $callback);
        }

        return ($cacheDriver === 'file')
            ? Cache::remember($key, $ttl, $callback)
            : Cache::tags('app-manager')->remember($key, $ttl, $callback);
    }
}

if (! function_exists('appManagerShopCacheData')) {
    // A day, as trial days and discounts change with time alone. A null result isn't cached.
    function appManagerShopCacheData($key, $callback)
    {
        return appManagerCacheData($key, $callback, 86400);
    }
}

if (! function_exists('appManagerShopCacheKey')) {
    // Built from the fields the request reads, not updated_at, so unrelated saves such as
    // token refreshes keep the cache. Dates keep microseconds and timezone so no two values collide.
    function appManagerShopCacheKey(string $prefix, $shopDomain, array $fields): string
    {
        $values = array_map(function ($value) {
            return $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i:s.u P') : $value;
        }, array_merge([$shopDomain], array_values($fields)));

        return 'app-manager.'.$prefix.'_'.$shopDomain.'_'.md5(serialize($values));
    }
}

if (! function_exists('deleteAppManagerCache')) {
    function deleteAppManagerCache() {
        $cacheDriver = config('app-manager.cache_driver');

        if ($cacheDriver === 'redis') {
                Cache::tags('app-manager')->flush();
        } else {
            Cache::flush();
        }
    }

}

if (! function_exists('isValidUser')) {
    function isValidUser($request) {
        $secret = config('app-manager.secret');
        $requestSecret = $request->header('token');
        return $secret === $requestSecret;
    }
}


