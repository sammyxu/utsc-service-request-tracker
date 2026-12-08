<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The second global middleware, straight after AssignCorrelationId (SD-15,
 * D-22): every response, web and API, error pages included, leaves with the
 * headers in 05 Security and Privacy Design, Headers and CSP.
 *
 * Pages get a strict Content Security Policy: the app's own stylesheets, ES
 * modules and images, and fetches back to the app, and nothing else. No inline
 * script, style or event handler, no eval, no data: URL, no CDN or web font.
 * JSON responses (the API and /up) load nothing, so their policy allows nothing.
 */
final class SecurityHeaders
{
    private const string PAGE_POLICY = "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'";

    private const string JSON_POLICY = "default-src 'none'; frame-ancestors 'none'";

    public function __construct(
        private readonly Application $app,
        private readonly AuthManager $auth,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;
        $production = $this->app->environment('production');

        // PHP sends X-Powered-By, with its version, while expose_php is on. Once PHP
        // has written output of its own (a startup warning with display_errors on,
        // such as an oversized body under composer dev), its headers are gone and
        // header_remove() would warn, turning a 413 into a logged server_error.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $headers->remove('X-Powered-By');

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'same-origin');
        $headers->set('X-Frame-Options', 'DENY');

        if ($this->isJson($request, $response)) {
            $headers->set('Content-Security-Policy', self::JSON_POLICY);
        } else {
            $headers->set('Content-Security-Policy', $production ? self::PAGE_POLICY.'; upgrade-insecure-requests' : self::PAGE_POLICY);
            $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
            $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        }

        // Browsers ignore HSTS over plain HTTP, and it must never pin a local or test host.
        if ($production && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // A page or JSON body made for a signed-in user is never stored by a browser
        // or proxy, so the next person on a shared campus computer cannot go back to it.
        if ($this->isAuthenticated()) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /**
     * Every API response is JSON (ForceJsonResponse), its empty 204s and CORS
     * preflight answers included; so is /up. Anything else is a page.
     */
    private function isJson(Request $request, Response $response): bool
    {
        return $request->is('api', 'api/*')
            || str_contains(strtolower((string) $response->headers->get('Content-Type')), 'json');
    }

    /**
     * Whether this request ran as a signed-in user: the auth or auth:sanctum
     * middleware, Sign In, or a page that asked who is signed in. Only a guard
     * the request already used is asked, so this never starts reading a session
     * or a token of its own.
     */
    private function isAuthenticated(): bool
    {
        return $this->auth->hasResolvedGuards() && $this->auth->guard()->hasUser();
    }
}
