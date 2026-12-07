<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

/*
| The security headers and the Content Security Policy (05 Security and Privacy
| Design, Headers and CSP; SD-15). Every expected value is a literal copied
| from 05, never read from the middleware, so a changed header fails here.
| X-Powered-By is added by PHP itself outside the CLI, so the README smoke
| check (curl -sI) proves its removal; here it must simply never appear.
*/

/**
 * The headers 05 sets or removes, by name, with null for a header that is absent.
 *
 * @return array<string, string|null>
 */
function securityHeadersOf(TestResponse $response): array
{
    $names = [
        'Content-Security-Policy',
        'X-Content-Type-Options',
        'Referrer-Policy',
        'X-Frame-Options',
        'Permissions-Policy',
        'Cross-Origin-Opener-Policy',
        'Strict-Transport-Security',
        'X-Powered-By',
    ];

    return array_combine($names, array_map(fn (string $name): ?string => $response->headers->get($name), $names));
}

/**
 * What every HTML response carries outside production.
 *
 * @return array<string, string|null>
 */
function securityHeadersForPages(): array
{
    return [
        'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'same-origin',
        'X-Frame-Options' => 'DENY',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        'Cross-Origin-Opener-Policy' => 'same-origin',
        'Strict-Transport-Security' => null,
        'X-Powered-By' => null,
    ];
}

/**
 * What every JSON response carries outside production: a policy that allows
 * nothing, and none of the page-only headers.
 *
 * @return array<string, string|null>
 */
function securityHeadersForJson(): array
{
    return [
        'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'same-origin',
        'X-Frame-Options' => 'DENY',
        'Permissions-Policy' => null,
        'Cross-Origin-Opener-Policy' => null,
        'Strict-Transport-Security' => null,
        'X-Powered-By' => null,
    ];
}

// T-179 | Should | M5 | RC.7, SD-15
// Signed in, the page is never stored (Cache-Control: no-store); signed out it keeps
// Laravel's default, so the no-store comes from being signed in.
test('T-179 an HTML page carries the security headers and the strict page policy', function (string $path, bool $signedIn, string $cacheControl) {
    if ($signedIn) {
        $this->actingAs(User::factory()->requester()->create());
    }

    $response = $this->get($path);

    $response->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('text/html; charset=utf-8')
        ->and(securityHeadersOf($response))->toBe(securityHeadersForPages())
        ->and($response->headers->get('Content-Security-Policy'))->not->toContain('unsafe-eval')->not->toContain('unsafe-inline')
        ->and($response->headers->get('Cache-Control'))->toBe($cacheControl);
})->with([
    'Sign In, signed out' => ['/sign-in', false, 'no-cache, private'],
    'My Requests, signed in' => ['/requests', true, 'no-store, private'],
])->group('f3');

// T-179 | Should | M5 | RC.7, SD-15
test('T-179 a JSON response carries the security headers and the JSON policy', function (string $path, bool $withToken, int $status, string $cacheControl) {
    $riley = User::factory()->requester()->create();
    submitRequest($riley);

    $response = $withToken
        ? withBearer($riley->createToken('test', ['*'], now()->addMinutes(480))->plainTextToken)->getJson($path)
        : $this->getJson($path);

    $response->assertStatus($status);

    expect($response->headers->get('Content-Type'))->toBe('application/json')
        ->and(securityHeadersOf($response))->toBe(securityHeadersForJson())
        ->and($response->headers->get('Content-Security-Policy'))->not->toContain('unsafe-eval')->not->toContain('unsafe-inline')
        ->and($response->headers->get('Cache-Control'))->toBe($cacheControl);
})->with([
    'GET /up' => ['/up', false, 200, 'no-cache, private'],
    'GET /api/v1/requests with a token' => ['/api/v1/requests', true, 200, 'no-store, private'],
    'GET /api/v1/requests without a token' => ['/api/v1/requests', false, 401, 'no-cache, private'],
])->group('f3');

// T-179 | Should | M5 | RC.7, SD-15
// Error responses are rendered inside the middleware stack, so they leave with the
// same headers: the page policy for the web's error pages, the JSON policy for the API.
test('T-179 a 404 carries the security headers', function (string $path, string $contentType, string $kind) {
    $response = $this->get($path);

    $response->assertNotFound();

    expect($response->headers->get('Content-Type'))->toBe($contentType)
        ->and(securityHeadersOf($response))->toBe($kind === 'page' ? securityHeadersForPages() : securityHeadersForJson())
        ->and($response->headers->get('Content-Security-Policy'))->not->toContain('unsafe-eval')->not->toContain('unsafe-inline');
})->with([
    'the web 404 page' => ['/no-such-page', 'text/html; charset=utf-8', 'page'],
    'the API 404' => ['/api/v1/no-such-endpoint', 'application/json', 'json'],
])->group('f3');

// T-179 | Should | M5 | RC.7, SD-15
test('T-179 the 500 page carries the security headers and the strict page policy', function () {
    Route::get('/test-only/server-error', fn () => throw new RuntimeException('Secret detail from the failed query'));

    $response = $this->get('/test-only/server-error');

    $response->assertInternalServerError();

    expect($response->headers->get('Content-Type'))->toBe('text/html; charset=utf-8')
        ->and(securityHeadersOf($response))->toBe(securityHeadersForPages());
})->group('f3');

// T-179 | Should | M5 | RC.7, SD-15
// Laravel's own health page loads its styles from a CDN; /up is the project's JSON route.
test('T-179 /up returns JSON with no third-party URLs', function () {
    $response = $this->get('/up');

    $response->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('application/json')
        ->and($response->getContent())->toBe('{"status":"up"}')
        ->and($response->getContent())->not->toContain('http')->not->toContain('//');
})->group('f3');

// T-179 | Should | M5 | RC.7, SD-15
// Production over HTTPS adds HSTS to every response and upgrade-insecure-requests to
// the page policy. HSTS needs both: production over plain HTTP gets none (browsers
// ignore it there), and neither does HTTPS outside production.
test('T-179 production adds HSTS over HTTPS and upgrade-insecure-requests to the page policy', function () {
    $pagePolicy = "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'";
    $hsts = 'max-age=31536000; includeSubDomains';

    // Outside production, even over HTTPS: no HSTS and no upgrade.
    $testing = $this->get('https://localhost/sign-in');

    expect($testing->headers->get('Strict-Transport-Security'))->toBeNull()
        ->and($testing->headers->get('Content-Security-Policy'))->toBe($pagePolicy);

    $this->app->detectEnvironment(fn (): string => 'production');

    $page = $this->get('https://localhost/sign-in');
    $json = $this->get('https://localhost/up');
    $plain = $this->get('http://localhost/sign-in');

    $page->assertOk();
    $json->assertOk();
    $plain->assertOk();

    expect(securityHeadersOf($page))->toBe([
        ...securityHeadersForPages(),
        'Content-Security-Policy' => $pagePolicy.'; upgrade-insecure-requests',
        'Strict-Transport-Security' => $hsts,
    ])
        ->and(securityHeadersOf($json))->toBe([...securityHeadersForJson(), 'Strict-Transport-Security' => $hsts])
        ->and(securityHeadersOf($plain))->toBe([
            ...securityHeadersForPages(),
            'Content-Security-Policy' => $pagePolicy.'; upgrade-insecure-requests',
        ]);
})->group('f3');
