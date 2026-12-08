<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\MalformedJsonException;
use Closure;
use Illuminate\Http\Request;
use JsonException;
use Symfony\Component\HttpFoundation\Response;

/**
 * In the api group, before authentication, so a broken body is the first failure
 * reported (04 API Design, Precedence): 400 malformed_json when
 *
 * - the body is sent as JSON but does not parse;
 * - it parses but is not a JSON object (an array, a string, a number or null);
 * - it looks like JSON (starts with { or [) but arrives without a JSON
 *   Content-Type, as curl -d alone sends it.
 *
 * An empty body means {}, and so does an empty JSON array, [], because PHP's
 * json_encode([]) writes an empty payload that way (Laravel's own test client
 * does it on every getJson() without data). Other bodies pass through untouched.
 */
final class RejectMalformedJson
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $body = ltrim($request->getContent());

        if ($body === '') {
            return $next($request);
        }

        if (! $request->isJson()) {
            if (str_starts_with($body, '{') || str_starts_with($body, '[')) {
                throw MalformedJsonException::missingContentType();
            }

            return $next($request);
        }

        try {
            $decoded = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw MalformedJsonException::notJson();
        }

        if (! is_object($decoded) && $decoded !== []) {
            throw MalformedJsonException::notAnObject();
        }

        return $next($request);
    }
}
