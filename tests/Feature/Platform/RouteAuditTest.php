<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\RouteCollectionInterface;
use Illuminate\Support\Facades\Route as Router;

/**
 * Every route that breaks one of T-173's route rules, one line each:
 * - every route except the few that must work signed out carries auth or auth:sanctum;
 * - no route name starts with storage. or sanctum. (framework routes that stay switched off);
 * - every route whose URI contains requests/{ names that parameter serviceRequest,
 *   so the visibility binding covers it.
 *
 * @return list<string>
 */
function routeAuditProblems(RouteCollectionInterface $routes): array
{
    // home is GET / (a redirect only); api.v1.tokens.store is POST /api/v1/tokens (M3);
    // fallback answers any other web URL with the 404 page (or a 405), which guests see too (S8).
    $signedOut = ['home', 'login', 'login.store', 'api.v1.tokens.store', 'health', 'fallback'];
    $problems = [];

    foreach ($routes->getRoutes() as $route) {
        $name = $route->getName();
        $label = ($name ?? '(unnamed)').' '.$route->uri();

        if ($name !== null && (str_starts_with($name, 'storage.') || str_starts_with($name, 'sanctum.'))) {
            $problems[] = "{$label}: a framework route that should be switched off";
        }

        $auth = array_filter(
            $route->gatherMiddleware(),
            fn (mixed $middleware): bool => $middleware === 'auth' || (is_string($middleware) && str_starts_with($middleware, 'auth:')),
        );

        if (! in_array($name, $signedOut, true) && $auth === []) {
            $problems[] = "{$label}: no auth middleware";
        }

        preg_match_all('~requests/\{(\w+)\??\}~', $route->uri(), $matches);

        foreach ($matches[1] as $parameter) {
            if ($parameter !== 'serviceRequest') {
                $problems[] = "{$label}: the request parameter is {{$parameter}}, not {serviceRequest}";
            }
        }
    }

    return $problems;
}

// T-173 | Should | M1 | R1.5, R5.5, R7.10, RG.8
test('T-173 every route is signed in unless it must not be, and every request parameter is serviceRequest', function () {
    // The audit must catch each broken rule, or a clean result would prove nothing.
    $broken = new RouteCollection;
    $broken->add((new Route(['GET'], 'requests/{id}', fn () => null))->name('requests.show'));
    $broken->add((new Route(['GET'], 'sanctum/csrf-cookie', fn () => null))->name('sanctum.csrf-cookie')->middleware('auth'));
    $broken->add(new Route(['GET'], 'reports', fn () => null));
    $broken->add((new Route(['POST'], 'api/v1/requests/{serviceRequest}/transitions', fn () => null))->name('api.v1.requests.transitions.store')->middleware('auth:sanctum'));

    expect(routeAuditProblems($broken))->toBe([
        'requests.show requests/{id}: no auth middleware',
        'requests.show requests/{id}: the request parameter is {id}, not {serviceRequest}',
        'sanctum.csrf-cookie sanctum/csrf-cookie: a framework route that should be switched off',
        '(unnamed) reports: no auth middleware',
    ]);

    $names = array_map(fn (Route $route): ?string => $route->getName(), Router::getRoutes()->getRoutes());

    expect($names)->toContain('home', 'health', 'fallback')
        ->and(routeAuditProblems(Router::getRoutes()))->toBe([]);
})->group('f1', 'f5', 'f7');
