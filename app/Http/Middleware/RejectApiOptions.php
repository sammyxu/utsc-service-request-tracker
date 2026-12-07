<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

/**
 * Global, after HandleCors: a plain OPTIONS request to a known API URL gets the
 * JSON 405 method_not_allowed, with an Allow header written the way every other
 * 405 writes it ("GET, HEAD"), like any other unsupported method (04 API Design,
 * Conventions and Status-Code Policy).
 *
 * The router answers OPTIONS itself, from a route it builds on the spot with an
 * empty text/html 200 and no middleware, so ForceJsonResponse and the error
 * envelope never see it. That route is the only one whose sole method is
 * OPTIONS, so its answer is replaced here, after routing, and no route is
 * registered for it. A CORS preflight (OPTIONS with Access-Control-Request-Method)
 * never gets here: HandleCors answers it first.
 */
final class RejectApiOptions
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $route = $request->route();

        if ($request->isMethod('OPTIONS') && $request->is('api', 'api/*') && $route instanceof Route && $route->methods() === ['OPTIONS']) {
            $allowed = array_values(array_filter(explode(',', (string) $response->headers->get('Allow'))));

            throw new MethodNotAllowedHttpException($allowed);
        }

        return $response;
    }
}
