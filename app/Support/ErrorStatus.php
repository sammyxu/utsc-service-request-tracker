<?php

declare(strict_types=1);

namespace App\Support;

use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * The status code of an HTTP error, and which statuses are failures on the
 * server's side. Each rule is written once: for the S8 error pages, for the
 * API's envelope (ApiErrorResponse) and for the report filter in
 * bootstrap/app.php.
 */
final class ErrorStatus
{
    /**
     * The code an error page's eyebrow names (S8): the $statusCode a renderer
     * passed in, else the HTTP exception's own status code, else the page's
     * default (400 on the 4xx fallback, 500 on the generic 500 page).
     */
    public static function of(mixed $statusCode, mixed $exception, int $default): int
    {
        if (is_numeric($statusCode)) {
            return (int) $statusCode;
        }

        return $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : $default;
    }

    /**
     * Whether a status is a failure on the server's side: any 5xx but 503,
     * which is maintenance mode's expected answer (php artisan down), with its
     * own page and envelope. A server failure gets the generic 500 page or the
     * server_error envelope, and it is reported with its stack trace and the
     * correlation ID, like any unexpected exception (S8; 05, SD-20).
     */
    public static function isServerFailure(int $status): bool
    {
        return $status >= 500 && $status !== 503;
    }
}
