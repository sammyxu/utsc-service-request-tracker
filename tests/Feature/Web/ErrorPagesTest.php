<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\LimiterKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\LayoutPages;
use Tests\Support\RequestGuards;

beforeEach(function () {
    // Every log record of the test, so a test can read what the exception
    // handler reported (06, PHPUnit Configuration).
    config([
        'logging.channels.error-pages-test' => ['driver' => 'monolog', 'handler' => TestHandler::class, 'level' => 'debug'],
        'logging.default' => 'error-pages-test',
    ]);
});

/**
 * What the exception handler reported during this test: the records above
 * warning (Laravel reports at error; the pages' own lines, such as
 * authz.denied, are at info).
 *
 * @return list<LogRecord>
 */
function errorPagesReported(): array
{
    $handler = Log::channel('error-pages-test')->getLogger()->getHandlers()[0];

    return array_values(array_filter($handler->getRecords(), fn (LogRecord $record): bool => $record->level->isHigherThan(Level::Warning)));
}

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

    // An expected answer, so nothing is reported (a 5xx is: see below).
    expect(errorPagesReported())->toBe([]);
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
// Any other 5xx raised as an HTTP exception, such as a 502 or 504, keeps its
// status and gets the generic 500 page on the minimal layout (errors/5xx), with
// the Reference the X-Correlation-ID header carries, whatever APP_DEBUG says;
// only the eyebrow names its own code. Without that view Laravel would render
// Symfony's plain "An Error Occurred" page, with an inline style the CSP blocks
// and no Reference. Like any unexpected failure it is reported under the same
// ID, so the Reference finds the log line the page says was written.
test('T-152 any other 5xx gets the generic 500 page with the reference', function (int $status, bool $debug) {
    config(['app.debug' => $debug]);
    $this->travelTo('2026-12-07 03:15:00');
    Route::get('/test-only/upstream-failed', fn () => abort($status, 'Secret detail from the upstream'));

    $response = $this->get('/test-only/upstream-failed');

    $response->assertStatus($status);

    $page = html($response);

    expect($page->filter('title')->text())->toBe('Something Went Wrong | Campus IT Service Request Tracker')
        ->and($page->filter('main .eyebrow')->text())->toBe("Error {$status}")
        ->and($page->filter('h1')->text())->toBe('Something Went Wrong')
        ->and($page->filter('main > p')->eq(1)->text())->toBe('An unexpected problem stopped this page from loading. It has been logged. Try again in a few minutes. If it keeps happening, contact IT support and quote the reference below.')
        ->and(visibleText($page->filter('main .reference')))->toBe('Reference: '.$response->headers->get('X-Correlation-ID').' | 6 Dec 2026, 10:15 p.m.')
        ->and($page->filter('main .reference code')->text())->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/')
        ->and($page->filter('main a')->each(fn (Crawler $a): string => $a->text()))->toBe(['Go to the Home Page'])
        ->and($page->filter('header .site-header__who, header nav'))->toHaveCount(0)
        ->and($page->filter('style, [style]'))->toHaveCount(0);

    $response->assertDontSee('Secret detail from the upstream')
        ->assertDontSee('An Error Occurred')
        ->assertDontSee('HttpException');

    $reported = errorPagesReported();

    expect($reported)->toHaveCount(1)
        ->and($reported[0]->level)->toBe(Level::Error)
        ->and($reported[0]->context['exception'] ?? null)->toBeInstanceOf(HttpException::class)
        ->and($reported[0]->context['exception']->getStatusCode())->toBe($status)
        ->and($reported[0]->extra['correlation_id'] ?? null)->toBe($response->headers->get('X-Correlation-ID'));
})->with([
    'a 502' => [502, false],
    'a 504' => [504, false],
    'a 502 with APP_DEBUG on' => [502, true],
])->group('f7');

// T-152 | Should | M4 | RC.5, RC.6, SD-20
test('T-152 the 419 page renders', function () {
    Route::get('/test-only/page-expired', fn () => abort(419));

    $response = $this->get('/test-only/page-expired');

    $response->assertStatus(419);

    $page = new Crawler((string) $response->getContent());

    expect($page->filter('title')->text())->toBe('Page Expired | Campus IT Service Request Tracker')
        ->and($page->filter('main .eyebrow')->text())->toBe('Error 419')
        ->and($page->filter('h1')->text())->toBe('This Page Has Expired')
        ->and($page->filter('main')->text())->toContain('Your last action was not saved because this page was out of date, for example after a long time without activity or after signing in or out in another tab. Go back, reload the page and try again.')
        ->and(errorPagesReported())->toBe([]);
})->group('f7');

// T-152 | Should | M4 | RC.5, RC.6, SD-20
// The other S8 pages, each with its own copy and never the exception's
// details: the 403 page starts with the policy's message (or the fallback
// reason), and the 429 page says how long to wait. Every other 4xx gets the
// fallback, 401 and 402 included, which Laravel would otherwise render with
// its own views (inline styles the CSP blocks, and none of the S8 copy).
// Each is an expected answer, 503 included, so none is reported.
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

    expect(errorPagesReported())->toBe([]);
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

// T-152 | Should | M4 | RC.5, RC.6, SD-20
// php artisan down (S8): every address gets the 503 page on the minimal layout,
// with the Reference the X-Correlation-ID header carries and no link. The guard
// runs before the web group, so no session starts and a guest on a protected
// page is not sent to Sign In. The health check keeps answering.
test('T-152 in maintenance mode every page gets the 503 page with the reference and no link', function () {
    $this->travelTo('2026-12-07 03:15:00');
    $maintenance = RequestGuards::downForMaintenance($this->app);

    foreach (['/sign-in', '/requests', '/no-such-page'] as $uri) {
        $response = $this->get($uri)->assertStatus(503)->assertCookieMissing((string) config('session.cookie'));
        $page = html($response);

        expect($page->filter('title')->text())->toBe('Temporarily Unavailable | Campus IT Service Request Tracker')
            ->and($page->filter('main .eyebrow')->text())->toBe('Error 503')
            ->and($page->filter('h1')->text())->toBe('The Tracker Is Temporarily Unavailable')
            ->and($page->filter('main > p')->eq(1)->text())->toBe('It is being updated. Try again in a few minutes.')
            ->and(visibleText($page->filter('main .reference')))->toBe('Reference: '.$response->headers->get('X-Correlation-ID').' | 6 Dec 2026, 10:15 p.m.')
            ->and($page->filter('main a'))->toHaveCount(0)
            ->and($page->filter('header .site-header__who, header nav'))->toHaveCount(0);
    }

    $this->get('/up')->assertOk()->assertExactJson(['status' => 'up']);

    // Maintenance is an expected answer, so nothing is reported.
    expect(errorPagesReported())->toBe([]);

    // Positive control: once the tracker is back up (php artisan up), the same addresses answer as usual.
    $maintenance->deactivate();

    $this->get('/sign-in')->assertOk();
    $this->get('/requests')->assertRedirect('/sign-in');
    $this->get('/no-such-page')->assertNotFound();
})->group('f7');

// T-152 | Should | M4 | RC.5, RC.6
// A form post larger than the server accepts (PHP's post_max_size) gets the 4xx
// fallback with its own status, 413, before anything reads the body: no session
// starts and the sign-in limiter counts nothing.
test('T-152 a form post larger than the server accepts gets the fallback page with its 413', function () {
    $fields = ['email' => 'riley.requester@example.com', 'password' => 'not-the-password'];
    $attempts = fn (): int => RateLimiter::attempts('sign-in:email-ip:'.LimiterKey::digest($fields['email'].'|127.0.0.1'));

    $response = $this->call('POST', '/sign-in', $fields, server: ['CONTENT_LENGTH' => RequestGuards::contentLengthOverLimit()]);

    $response->assertStatus(413)->assertCookieMissing((string) config('session.cookie'));

    $page = html($response);

    expect($page->filter('title')->text())->toBe('Request Not Completed | Campus IT Service Request Tracker')
        ->and($page->filter('main .eyebrow')->text())->toBe('Error 413')
        ->and($page->filter('h1')->text())->toBe('We Could Not Complete That Action')
        ->and($page->filter('main > p')->eq(1)->text())->toBe('Go back and try again. If it keeps happening, contact IT support and quote the reference below.')
        ->and($page->filter('main .reference code')->text())->toBe($response->headers->get('X-Correlation-ID'))
        ->and($page->filter('main a')->each(fn (Crawler $a): string => $a->text()))->toBe(['Go to Sign In'])
        ->and($attempts())->toBe(0)
        ->and(errorPagesReported())->toBe([]);

    $response->assertDontSee('The POST data is too large.')
        ->assertDontSee('PostTooLargeException');

    // Positive control: the same post within the limit gets Sign In's own answer,
    // and the limiter counts it.
    $this->from('/sign-in')->post('/sign-in', $fields)->assertRedirect('/sign-in')->assertSessionHasErrors('email');

    expect($attempts())->toBe(1);
})->group('f7');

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

// T-152 | Should | M4 | RC.5, RC.6
// The two fallbacks read their eyebrow's code the same way (ErrorStatus::of):
// the $statusCode a renderer passes in wins (S8), then the HTTP exception's own
// status code, then the page's default, 400 on the 4xx fallback and 500 on the
// generic 500 page that errors/5xx renders.
test('T-152 the 4xx and 5xx fallbacks name the passed status code, else the exception\'s, else their default', function (string $view, array $data, string $eyebrow) {
    Route::middleware('web')->get('/test-only/fallback', fn () => response()->view($view, $data, 500));

    $page = html($this->get('/test-only/fallback'));

    expect($page->filter('main .eyebrow')->text())->toBe($eyebrow);
})->with([
    '4xx, passed in' => ['errors.4xx', ['statusCode' => 405, 'exception' => new HttpException(413)], 'Error 405'],
    "4xx, the exception's" => ['errors.4xx', ['exception' => new HttpException(413)], 'Error 413'],
    '4xx, the default' => ['errors.4xx', [], 'Error 400'],
    '5xx, passed in' => ['errors.5xx', ['statusCode' => 504, 'exception' => new HttpException(502)], 'Error 504'],
    "5xx, the exception's" => ['errors.5xx', ['exception' => new HttpException(502)], 'Error 502'],
    '500, the default' => ['errors.500', [], 'Error 500'],
])->group('f7');

// T-152 | Should | M4 | RC.5, RC.6, SD-20
// Whatever APP_DEBUG says: with it on, Laravel would otherwise show its debug
// page, with the exception's message, class, file paths and stack trace.
// The HTTP error pages and the web redirects keep their own answers.
test('T-152 the 500 page stays generic with APP_DEBUG on, and the other answers keep their own pages and redirects', function () {
    config(['app.debug' => true]);

    Route::get('/test-only/server-error', fn () => throw new RuntimeException('Secret detail from the failed query'));
    Route::middleware('web')->get('/test-only/denied', fn () => abort(403, 'Only agents can assign requests.'));

    $response = $this->get('/test-only/server-error');

    $response->assertInternalServerError();

    $page = new Crawler((string) $response->getContent());

    expect($page->filter('title')->text())->toBe('Something Went Wrong | Campus IT Service Request Tracker')
        ->and($page->filter('h1')->text())->toBe('Something Went Wrong')
        ->and($page->filter('main > p')->eq(1)->text())->toBe('An unexpected problem stopped this page from loading. It has been logged. Try again in a few minutes. If it keeps happening, contact IT support and quote the reference below.');

    $response->assertDontSee('Secret detail from the failed query')
        ->assertDontSee('RuntimeException')
        ->assertDontSee(base_path());

    // An HTTP error keeps its own page and message.
    $denied = new Crawler((string) $this->get('/test-only/denied')->assertForbidden()->getContent());

    expect($denied->filter('h1')->text())->toBe('You Do Not Have Access to This Page')
        ->and($denied->filter('main > p')->eq(1)->text())->toBe('Only agents can assign requests. If you think this is a mistake, contact IT support and quote the reference below.');

    $this->get('/no-such-page')->assertNotFound();

    // A guest still goes to Sign In, and a failed sign-in still goes back with its errors.
    $this->get('/requests')->assertRedirect('/sign-in');
    $this->from('/sign-in')->post('/sign-in', ['email' => '', 'password' => ''])->assertRedirect('/sign-in');
})->group('f7');

// T-152 | Should | M4 | RC.5, R1.4, R1.5
// On the real routes the view composer gives the error pages the signed-in
// viewer: a policy denial (the can: middleware) and a request the viewer
// cannot see keep the signed-in header, and the one link suits the role.
test('T-152 a policy denial and a request the viewer cannot see keep the signed-in header and link by role', function () {
    $requester = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $owner = User::factory()->requester()->create();
    $agent = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $hidden = submitRequest($owner);

    // An agent on New Request: the 403 page with the policy's message.
    $denied = new Crawler((string) $this->actingAs($agent)->get('/requests/new')->assertForbidden()->getContent());

    expect($denied->filter('title')->text())->toBe('Access Denied | Campus IT Service Request Tracker')
        ->and($denied->filter('main > p')->eq(1)->text())->toBe('Only requesters can submit requests. If you think this is a mistake, contact IT support and quote the reference below.')
        ->and(visibleText($denied->filter('header .site-header__who')))->toBe('Avery Agent | Agent')
        ->and($denied->filter('header nav a')->each(fn (Crawler $a): string => $a->text()))->toBe(['Request Queue'])
        ->and($denied->filter('main a')->each(fn (Crawler $a): array => [$a->text(), $a->attr('href')]))->toBe([['Go to Request Queue', route('requests.index')]]);

    // Another requester's request: the 404 page, with the requester's header and link.
    $missing = new Crawler((string) $this->actingAs($requester)->get("/requests/{$hidden->id}")->assertNotFound()->getContent());

    expect($missing->filter('title')->text())->toBe('Page Not Found | Campus IT Service Request Tracker')
        ->and(visibleText($missing->filter('header .site-header__who')))->toBe('Riley Requester | Requester')
        ->and($missing->filter('main a')->each(fn (Crawler $a): array => [$a->text(), $a->attr('href')]))->toBe([['Go to My Requests', route('requests.index')]]);

    // Positive controls: the owner sees the request, and a requester may open New Request.
    $this->actingAs($owner)->get("/requests/{$hidden->id}")->assertOk();
    $this->actingAs($requester)->get('/requests/new')->assertOk();
})->group('f7');

// T-152 | Should | M4 | RC.5, R1.4
// An unknown address is the same 404 page as a missing request (S8): the
// fallback route answers it inside the web group, so the session starts and a
// signed-in viewer keeps their header and link. Without it no route would match,
// no session would start, and the page would show the signed-out header and
// "Go to Sign In". (In a test the signed-in user stays in memory between
// requests, so the session cookie and the matched route prove the web group ran.)
test('T-152 an unknown address gets the same 404 page as a missing request, and a wrong method keeps its 405', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $cookie = (string) config('session.cookie');
    $mainWithoutReference = function (Crawler $page): string {
        $main = $page->filter('main');

        foreach ($main->filter('.reference') as $reference) {
            $reference->parentNode?->removeChild($reference);
        }

        return $main->html();
    };

    // Signed in through the form, as in a browser.
    $this->post('/sign-in', ['email' => $riley->email, 'password' => 'password'])->assertRedirect('/requests');

    $missing = html($this->get('/requests/999999')->assertNotFound());

    // An error page belongs to no nav item, so the header marks none (S8 draws the
    // shared header alone, where S6 notes that Request Queue keeps its bar).
    expect($missing->filter('header nav a.is-current, header nav a[aria-current]'))->toHaveCount(0)
        ->and($missing->filter('header nav a')->each(fn (Crawler $a): string => $a->text()))->toBe(['My Requests', 'New Request']);

    foreach (['/no-such-page', '/requests/SR-0042', '/requests/new/extra', '/apiary'] as $uri) {
        $page = html($this->get($uri)->assertNotFound()->assertCookie($cookie));

        expect(Route::currentRouteName())->toBe('fallback')
            ->and(Route::current()?->gatherMiddleware())->toContain('web')->not->toContain('auth')
            ->and($page->filter('title')->text())->toBe('Page Not Found | Campus IT Service Request Tracker')
            ->and(visibleText($page->filter('header .site-header__who')))->toBe('Riley Requester | Requester')
            ->and($page->filter('main a')->each(fn (Crawler $a): array => [$a->text(), $a->attr('href')]))->toBe([['Go to My Requests', route('requests.index')]])
            ->and($page->filter('header')->outerHtml())->toBe($missing->filter('header')->outerHtml())
            ->and($mainWithoutReference($page))->toBe($mainWithoutReference($missing));
    }

    // Any method on an unknown address is a 404 too.
    $this->post('/no-such-page')->assertNotFound();
    $this->delete('/no-such-page')->assertNotFound();

    // A known address by the wrong method keeps the router's answers.
    $this->get('/sign-out')->assertStatus(405)->assertHeader('Allow', 'POST');
    $this->put('/requests')->assertStatus(405)->assertHeader('Allow', 'GET, HEAD, POST');
    $this->call('OPTIONS', '/requests')->assertOk()->assertHeader('Allow', 'GET,HEAD,POST');

    // The API's addresses never reach it, so they keep the API's answers and start no session.
    $this->get('/api/v1/no-such-endpoint')->assertNotFound()->assertCookieMissing($cookie);

    expect(caught(fn () => Route::getRoutes()->match(Request::create('/api/v1/no-such-endpoint'))))->toBeInstanceOf(NotFoundHttpException::class)
        ->and(caught(fn () => Route::getRoutes()->match(Request::create('/api'))))->toBeInstanceOf(NotFoundHttpException::class);

    // Signed out, an unknown address is still the 404 page, never Sign In.
    $this->post('/sign-out')->assertRedirect('/sign-in');

    $guest = html($this->get('/no-such-page')->assertNotFound());

    expect($guest->filter('header .site-header__who'))->toHaveCount(0)
        ->and($guest->filter('main a')->each(fn (Crawler $a): array => [$a->text(), $a->attr('href')]))->toBe([['Go to Sign In', route('login')]]);
})->group('f7');
