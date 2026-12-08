<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Responses\ApiErrorResponse;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * First in the api group: every API response is JSON, whatever the Accept header
 * says (04 API Design, Conventions). Treating the request as one that expects
 * JSON means a missing token is a JSON 401, never a redirect to Sign In, and a
 * validation failure is a JSON 422, never a redirect back.
 *
 * It also gives every JSON body the project's encoding (unescaped slashes and
 * Unicode), so URLs and names read as they are.
 */
final class ForceJsonResponse
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        $response = $next($request);

        if ($response instanceof JsonResponse && ($response->getEncodingOptions() & ApiErrorResponse::JSON_FLAGS) !== ApiErrorResponse::JSON_FLAGS) {
            // Re-encoding replaces the response's original value, which resources and tests read.
            $original = $response->original;
            $response->setEncodingOptions($response->getEncodingOptions() | ApiErrorResponse::JSON_FLAGS);
            $response->original = $original;
        }

        return $response;
    }
}
