<?php

namespace App\Services;

/**
 * Small fixed-window rate limiter built on the framework cache (file handler
 * in the current deployment). Used for /auth/login and /auth/refresh.
 */
class ApiRateLimiter
{
    private function key(string $name): string
    {
        // sha1 keeps keys free of cache-reserved characters and avoids
        // leaking the identity into the cache namespace.
        return 'dinovix_api_rl_' . sha1($name);
    }

    public function allowed(string $name, int $limit, int $windowSeconds): bool
    {
        $cache = \Config\Services::cache();
        $key   = $this->key($name);
        $hits  = $cache->get($key);
        $hits  = is_numeric($hits) ? (int) $hits : 0;
        if ($hits >= $limit) {
            return false;
        }
        $cache->save($key, $hits + 1, $windowSeconds);
        return true;
    }

    public function clear(string $name): void
    {
        \Config\Services::cache()->delete($this->key($name));
    }
}
