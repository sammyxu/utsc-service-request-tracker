<?php

declare(strict_types=1);

namespace App\Support;

use SensitiveParameter;

/**
 * Rate-limiter keys as HMAC-SHA-256 digests under the app key (SD-04, A-20), so
 * the cache holds no plain email or IP address. Laravel's own limiter-key
 * hashing uses MD5, so AppServiceProvider switches it off
 * (ThrottleRequests::shouldHashKeys(false)) and the keys arrive here already
 * digested. A lookup digest, not encryption or a password hash.
 */
final class LimiterKey
{
    public static function digest(#[SensitiveParameter] string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }
}
