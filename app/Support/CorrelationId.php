<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

/**
 * The one identifier per HTTP request that ties a response, its error body and
 * the log lines together (D-19). It is a ULID, kept in Laravel's Context so
 * every log line carries it, sent as the X-Correlation-ID header and repeated as
 * correlation_id in error bodies. People see it as "Reference".
 *
 * Inbound correlation headers are never read: the server always makes its own,
 * which keeps client-chosen text out of the logs.
 */
final class CorrelationId
{
    public const HEADER = 'X-Correlation-ID';

    public const CONTEXT_KEY = 'correlation_id';

    /**
     * Start a new correlation ID for this request, replacing any earlier one.
     */
    public static function start(): string
    {
        $id = (string) Str::ulid();

        Context::add(self::CONTEXT_KEY, $id);

        return $id;
    }

    /**
     * This request's correlation ID. AssignCorrelationId, the first global
     * middleware, starts it; anything that runs before it gets a new one.
     */
    public static function current(): string
    {
        $id = Context::get(self::CONTEXT_KEY);

        return is_string($id) && $id !== '' ? $id : self::start();
    }
}
