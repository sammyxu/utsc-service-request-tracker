<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Rate-limiter keys as HMAC-SHA-256 digests, keyed with the app key, so the
 * cache table holds no plain email or IP addresses (SD-04, A-20). Laravel's own
 * key hashing (MD5) is switched off with ThrottleRequests::shouldHashKeys(false).
 * These are lookup digests, not password hashing or encryption.
 */
final class LimiterKey
{
    public static function digest(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }
}
