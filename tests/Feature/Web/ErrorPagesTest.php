<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\LayoutPages;

// T-152 | Should | M4 | RC.5, RC.6, SD-20
// The error views in resources/views/errors render through Laravel's own
// exception handler here; the project's renderer (bootstrap/app.php) maps its
// exceptions to the same views.
test('T-152 the 404 page is generic', function () {
    $response = $this->get('/no-such-page');

    $response->assertNotFound();

    $page = new Crawler((string) $response->getContent());

    expect($page->filter('title')->text())->toBe('Page Not Found | Campus IT Service Request Tracker')
        ->and($page->filter('main .eyebrow')->text())->toBe('Error 404')
        ->and($page->filter('h1')->text())->toBe('Page Not Found')
        ->and($page->filter('main')->text())->toContain('We could not find that page. Check the address, or use the link below to continue.');

    // Not Symfony's or Laravel's own text, which names the route or the model.
    $response->assertDontSee('could not be found')
        ->assertDontSee('No query results')
        ->assertDontSee('NotFoundHttpException');
})->group('f7');

// T-152 | Should | M4 | RC.5, RC.6, SD-20
test('T-152 the 500 page shows the reference and never the exception message', function () {
    Route::get('/test-only/server-error', function () {
        Context::addIf('correlation_id', '01KC2Z8Q4N6V3J5T7W9X1Y2Z3A');

        throw new RuntimeException('Secret detail from the failed query');
    });

    $response = $this->get('/test-only/server-error');

    $response->assertInternalServerError();

    $page = new Crawler((string) $response->getContent());
    $reference = $page->filter('main .reference code')->text();

    expect($page->filter('title')->text())->toBe('Something Went Wrong | Campus IT Service Request Tracker')
        ->and($page->filter('main .eyebrow')->text())->toBe('Error 500')
        ->and($page->filter('h1')->text())->toBe('Something Went Wrong')
        ->and($page->filter('main')->text())->toContain('An unexpected problem stopped this page from loading. It has been logged. Try again in a few minutes. If it keeps happening, contact IT support and quote the reference below.')
        ->and($page->filter('main .reference')->text())->toStartWith('Reference: ')
        ->and($reference)->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/')
        ->and($page->filter('main a')->text())->toBe('Go to the Home Page');

    // Once the correlation middleware runs, the page quotes the ID it sent.
    if ($response->headers->has('X-Correlation-ID')) {
        expect($reference)->toBe($response->headers->get('X-Correlation-ID'));
    }

    $response->assertDontSee('Secret detail from the failed query')
        ->assertDontSee('RuntimeException')
        ->assertDontSee(base_path());
})->group('f7');

// T-152 | Should | M4 | RC.5, RC.6, SD-20
test('T-152 the 419 page renders', function () {
    Route::get('/test-only/page-expired', fn () => abort(419));

    $response = $this->get('/test-only/page-expired');

    $response->assertStatus(419);

    $page = new Crawler((string) $response->getContent());

    expect($page->filter('title')->text())->toBe('Page Expired | Campus IT Service Request Tracker')
        ->and($page->filter('main .eyebrow')->text())->toBe('Error 419')
        ->and($page->filter('h1')->text())->toBe('This Page Has Expired')
        ->and($page->filter('main')->text())->toContain('Your last action was not saved because this page was out of date, for example after a long time without activity or after signing in or out in another tab. Go back, reload the page and try again.');
})->group('f7');

// T-152 | Should | M4 | RC.5, RC.6, SD-20
// The other S8 pages, each with its own copy and never the exception's
// details: the 403 page starts with the policy's message (or the fallback
// reason), and the 429 page says how long to wait. Every other 4xx gets the
// fallback, 401 and 402 included, which Laravel would otherwise render with
// its own views (inline styles the CSP blocks, and none of the S8 copy).
test('T-152 the other error pages show their own copy', function (string $uri, int $status, string $title, string $eyebrow, string $heading, string $body, ?string $link) {
    Route::get('/test-only/denied', fn () => abort(403, 'Only requesters can submit requests.'));
    Route::get('/test-only/denied-by-default', fn () => abort(403, 'This action is unauthorized.'));
    Route::get('/test-only/denied-without-reason', fn () => abort(403));
    Route::get('/test-only/throttled', fn () => abort(429, 'Too Many Attempts.', ['Retry-After' => '42']));
    Route::get('/test-only/throttled-for-a-second', fn () => abort(429, 'Too Many Attempts.', ['Retry-After' => '1']));
    Route::get('/test-only/throttled-without-retry-after', fn () => abort(429));
    Route::get('/test-only/unavailable', fn () => abort(503, 'Down for maintenance details'));
    Route::post('/test-only/post-only', fn () => 'never shown');
    Route::get('/test-only/unauthorized', fn () => abort(401, 'Unauthorized details'));
    Route::get('/test-only/payment-required', fn () => abort(402));

    $response = $this->get($uri);

    $response->assertStatus($status);

    $page = new Crawler((string) $response->getContent());

    expect($page->filter('title')->text())->toBe($title.' | Campus IT Service Request Tracker')
        ->and($page->filter('main .eyebrow')->text())->toBe($eyebrow)
        ->and($page->filter('h1')->text())->toBe($heading)
        ->and($page->filter('main > p')->eq(1)->text())->toBe($body)
        ->and($page->filter('main a')->each(fn (Crawler $a): string => $a->text()))->toBe($link === null ? [] : [$link]);

    $response->assertDontSee('Down for maintenance details')
        ->assertDontSee('Unauthorized details')
        ->assertDontSee('HttpException');
})->with([
    'policy denial' => ['/test-only/denied', 403, 'Access Denied', 'Error 403', 'You Do Not Have Access to This Page', 'Only requesters can submit requests. If you think this is a mistake, contact IT support and quote the reference below.', 'Go to Sign In'],
    "Laravel's default denial" => ['/test-only/denied-by-default', 403, 'Access Denied', 'Error 403', 'You Do Not Have Access to This Page', 'Your account does not have permission to do this. If you think this is a mistake, contact IT support and quote the reference below.', 'Go to Sign In'],
    'denial without a message' => ['/test-only/denied-without-reason', 403, 'Access Denied', 'Error 403', 'You Do Not Have Access to This Page', 'Your account does not have permission to do this. If you think this is a mistake, contact IT support and quote the reference below.', 'Go to Sign In'],
    'throttled' => ['/test-only/throttled', 429, 'Too Many Attempts', 'Error 429', 'Too Many Attempts', 'You have tried this too many times in a short period. Wait 42 seconds, then try again.', 'Go to the Home Page'],
    'throttled for one second' => ['/test-only/throttled-for-a-second', 429, 'Too Many Attempts', 'Error 429', 'Too Many Attempts', 'You have tried this too many times in a short period. Wait 1 second, then try again.', 'Go to the Home Page'],
    'throttled without Retry-After' => ['/test-only/throttled-without-retry-after', 429, 'Too Many Attempts', 'Error 429', 'Too Many Attempts', 'You have tried this too many times in a short period. Wait a minute, then try again.', 'Go to the Home Page'],
    'maintenance' => ['/test-only/unavailable', 503, 'Temporarily Unavailable', 'Error 503', 'The Tracker Is Temporarily Unavailable', 'It is being updated. Try again in a few minutes.', null],
    'any other 4xx' => ['/test-only/post-only', 405, 'Request Not Completed', 'Error 405', 'We Could Not Complete That Action', 'Go back and try again. If it keeps happening, contact IT support and quote the reference below.', 'Go to Sign In'],
    'a 401' => ['/test-only/unauthorized', 401, 'Request Not Completed', 'Error 401', 'We Could Not Complete That Action', 'Go back and try again. If it keeps happening, contact IT support and quote the reference below.', 'Go to Sign In'],
    'a 402' => ['/test-only/payment-required', 402, 'Request Not Completed', 'Error 402', 'We Could Not Complete That Action', 'Go back and try again. If it keeps happening, contact IT support and quote the reference below.', 'Go to Sign In'],
])->group('f7');

// T-152 | Should | M4 | RC.5, R1.4
// The 4xx pages keep the shared header, so a signed-in viewer still sees their
// name and role, and their one link suits the viewer.
test('T-152 the error pages link to the right place for each viewer', function (?array $viewer, string $user, string $label, string $route) {
    LayoutPages::register([]);
    Route::middleware('web')->get('/test-only/not-found', fn () => response()->view('errors.404', ['viewer' => $viewer], 404));

    $page = new Crawler((string) $this->get('/test-only/not-found')->assertNotFound()->getContent());

    expect($page->filter('main a')->text())->toBe($label)
        ->and($page->filter('main a')->attr('href'))->toBe(route($route))
        ->and($page->filter('header .site-header__who')->each(fn (Crawler $who): string => $who->text()))->toBe($user === '' ? [] : [$user]);
})->with([
    'requester' => [LayoutPages::REQUESTER, 'Riley Requester | , Requester', 'Go to My Requests', 'requests.index'],
    'agent' => [LayoutPages::AGENT, 'Avery Agent | , Agent', 'Go to Request Queue', 'requests.index'],
    'signed out' => [null, '', 'Go to Sign In', 'login'],
])->group('f7');
