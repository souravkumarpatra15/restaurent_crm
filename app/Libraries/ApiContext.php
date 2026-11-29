<?php

namespace App\Libraries;

/**
 * Per-request context populated by ApiAuthFilter. Controllers use this for
 * audit logging and idempotency; it is never populated from client input.
 */
final class ApiContext
{
    public static ?int $tokenId = null;
    public static ?int $userId = null;
    public static ?string $roleSlug = null;

    public static function reset(): void
    {
        self::$tokenId  = null;
        self::$userId   = null;
        self::$roleSlug = null;
    }
}
