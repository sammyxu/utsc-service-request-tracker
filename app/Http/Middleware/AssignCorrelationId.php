<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\CorrelationId;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The first global middleware (D-19, SD-20): it gives every request a new
 * correlation ID, so every log line written while handling it carries the ID,
 * and sends the ID back as X-Correlation-ID on every response, web and API,
 * errors included. An inbound X-Correlation-ID or X-Request-Id header is never
 * read or echoed.
 */
final class AssignCorrelationId
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $id = CorrelationId::start();

        $response = $next($request);
        $response->headers->set(CorrelationId::HEADER, $id);

        return $response;
    }
}
