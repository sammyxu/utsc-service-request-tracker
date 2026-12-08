<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\RepositoryFiles;
use Tests\Support\Screens;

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
        'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",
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

/**
 * Whether CSS or JavaScript loads a data: URL: url(data:...) in CSS, or a
 * quoted string that starts with data:, as image-set() or an image's src would
 * take. A [data-state] selector, element.dataset and the words "data:" in a
 * comment are not one.
 */
function codeLoadsDataUrl(string $code): bool
{
    return preg_match('~url\(\s*[\'"]?\s*data:|[\'"`]\s*data:~i', $code) === 1;
}

/**
 * The stylesheets and scripts a page loads from the app, as paths in the
 * repository (public/css/tokens.css).
 *
 * @return list<string>
 */
function assetsLoadedBy(Crawler $page): array
{
    $root = rtrim(url('/'), '/');
    $paths = [];

    foreach ($page->filter('link[href], script[src]')->each(fn (Crawler $node): string => (string) ($node->attr('href') ?? $node->attr('src'))) as $url) {
        $path = match (true) {
            str_starts_with($url, $root.'/') => substr($url, strlen($root)),
            str_starts_with($url, '/') && ! str_starts_with($url, '//') => $url,
            default => null,
        };

        if ($path !== null) {
            $paths[] = 'public'.strtok($path, '?#');
        }
    }

    return $paths;
}

/**
 * Where a page refers to a data: URL, which the page policy (img-src 'self')
 * does not allow: an attribute whose value is one (an image's src, a srcset
 * candidate, an SVG image's href, a link's href), CSS in a <style> element or a
 * style attribute, or a stylesheet or script the page loads from the app. Text
 * is never read, so copy such as "Data: lost" is not a reference.
 *
 * @return list<string> each reference, as "<img src>", "<style>" or the path of the file
 */
function dataUrlsOnPage(string $html): array
{
    $page = new Crawler($html, url('/'));
    $document = $page->getNode(0)?->ownerDocument;
    $attributes = $document === null ? false : (new DOMXPath($document))->query('//@*');
    $found = [];

    foreach ($attributes === false ? [] : $attributes as $attribute) {
        if (! $attribute instanceof DOMAttr) {
            continue;
        }

        $name = $attribute->name;
        $value = $attribute->value;
        $isUrl = preg_match(in_array($name, ['srcset', 'imagesrcset'], true) ? '~(^|,)\s*data:~i' : '~^\s*data:~i', $value) === 1;

        if ($isUrl || ($name === 'style' && codeLoadsDataUrl($value))) {
            $found[] = '<'.$attribute->ownerElement?->localName.' '.$name.'>';
        }
    }

    foreach ($page->filter('style')->each(fn (Crawler $style): string => $style->text('', false)) as $css) {
        if (codeLoadsDataUrl($css)) {
            $found[] = '<style>';
        }
    }

    foreach (assetsLoadedBy($page) as $path) {
        if (codeLoadsDataUrl(RepositoryFiles::read($path))) {
            $found[] = $path;
        }
    }

    return $found;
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
// The positive control for the scan below: it finds a data: URL wherever a page
// could use one, and lets ordinary markup, copy and code through.
test('T-179 the data: URL scan finds each kind of reference and nothing else', function () {
    $page = <<<'HTML'
        <!DOCTYPE html>
        <html lang="en-CA">
        <head>
        <title>Example Page | Campus IT Service Request Tracker</title>
        <link rel="icon" href=" data:,">
        <link rel="stylesheet" href="/css/tokens.css">
        <style>.logo { background: url( "data:image/png;base64,AAAA"); }</style>
        </head>
        <body>
        <img src="DATA:image/gif;base64,R0lGODlhAQABAAAAACw=" alt="">
        <img src="/favicon.ico" srcset="/favicon.ico 1x, data:image/png;base64,AAAA 2x" alt="">
        <svg aria-hidden="true"><image href="data:image/svg+xml,%3Csvg%3E%3C/svg%3E"></image></svg>
        <div style="background-image: url(data:image/png;base64,AAAA)"></div>
        <p class="note" data-state="new" title="Seed data: four accounts">Data: lost after the update</p>
        <a href="/requests?data=1">Requests</a>
        <input name="title" value="Metadata: none">
        </body>
        </html>
        HTML;

    expect(dataUrlsOnPage($page))->toBe(['<link href>', '<img src>', '<img srcset>', '<image href>', '<div style>', '<style>'])
        ->and(assetsLoadedBy(new Crawler($page, url('/'))))->toBe(['public/css/tokens.css']);

    $caught = [
        '.logo { background: url(data:image/png;base64,AAAA); }',
        ".logo { background: url( 'data:image/png;base64,AAAA'); }",
        '.logo { background-image: image-set("data:image/png;base64,AAAA" 1x); }',
        "image.src = 'data:image/png;base64,AAAA';",
        'image.src = `data:${type};base64,${body}`;',
    ];
    $allowed = [
        '.badge[data-state="new"] { color: inherit; }',
        'const state = button.dataset.state;',
        "dialog.querySelector('[data-session-timeout-stay]');",
        '/* Seed data: four accounts */',
    ];

    foreach ($caught as $sample) {
        expect(codeLoadsDataUrl($sample))->toBeTrue("The scan misses {$sample}");
    }

    foreach ($allowed as $sample) {
        expect(codeLoadsDataUrl($sample))->toBeFalse("The scan flags {$sample}");
    }
})->group('f3');

// T-179 | Should | M5 | RC.7, SD-15
// The page policy allows images from the app alone (img-src 'self', with no
// data:), so no page may need a data: URL. Every screen, signed out and as each
// role, the error pages and the local-only Demo Accounts panel included, carries
// the page headers exactly, and neither the page nor a stylesheet or script it
// loads refers to one.
test('T-179 every page carries the page policy and refers to no data: URL', function (?string $email, string $uri, int $status, bool $local = false) {
    $this->seed(DatabaseSeeder::class);
    Screens::registerErrorPages();

    if ($local) {
        config(['demo.show_accounts' => true]);
        $this->app->detectEnvironment(fn (): string => 'local');
    }

    if ($email !== null) {
        $this->actingAs(User::query()->where('email', $email)->sole());
    }

    $response = $this->get($uri);

    $response->assertStatus($status);

    expect(securityHeadersOf($response))->toBe(securityHeadersForPages())
        ->and(assetsLoadedBy(html($response)))->toContain('public/css/tokens.css', 'public/css/base.css', 'public/css/layout.css', 'public/css/components.css', 'public/js/submit-once.js', 'public/js/focus-on-load.js')
        ->and(dataUrlsOnPage((string) $response->getContent()))->toBe([]);
})->with([
    'Sign In' => [null, '/sign-in', 200],
    'Sign In with the Demo Accounts panel, locally' => [null, '/sign-in', 200, true],
    'the 404 page, signed out' => [null, '/no-such-page', 404],
    'the 419 page' => [null, '/test-only/page-expired', 419],
    'the 429 page' => [null, '/test-only/throttled', 429],
    'the other 4xx page' => [null, '/test-only/post-only', 405],
    'the 500 page' => [null, '/test-only/server-error', 500],
    'the 503 page' => [null, '/test-only/unavailable', 503],
    'the other 5xx page' => [null, '/test-only/bad-gateway', 502],
    ...Screens::signedIn(),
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
    $pagePolicy = securityHeadersForPages()['Content-Security-Policy'];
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
