<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Route;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\LayoutPages;

beforeEach(function () {
    LayoutPages::register([
        'signed-in' => LayoutPages::bare('layouts.app', ['viewer' => LayoutPages::AGENT]),
        'guest' => LayoutPages::bare('layouts.app'),
        'minimal' => LayoutPages::bare('layouts.minimal'),
    ]);
});

// T-183 | Must | M4 | RC.11, D-32
// The layout half: every signed-in layout renders the time-out dialog with the
// configured lifetime and the CSRF meta tag that Stay Signed In sends, and
// loads session-timeout.js; signed-out pages get none of them. The keep-alive
// half (POST /session/keep-alive) is tested with its route.
test('T-183 signed-in pages render the session time-out warning with the configured lifetime and the CSRF meta tag', function () {
    config(['session.lifetime' => 45]);

    $response = $this->get('/test-only/page/signed-in');
    $page = new Crawler((string) $response->getContent());
    $dialog = $page->filter('dialog#session-timeout');

    expect($dialog)->toHaveCount(1)
        ->and($dialog->attr('data-lifetime-minutes'))->toBe('45')
        ->and($dialog->attr('aria-labelledby'))->toBe('session-timeout-title')
        ->and($dialog->filter('h2#session-timeout-title')->text())->toBe('Your Session Is About to End')
        ->and($dialog->filter('h2')->attr('tabindex'))->toBe('-1')
        ->and($dialog->filter('p')->first()->text())->toBe('For your security, you will be signed out in about 5 minutes because there has been no activity. Anything you have typed but not submitted will be lost.')
        ->and($dialog->filter('button')->each(fn (Crawler $button): string => $button->text()))->toBe(['Stay Signed In', 'Sign Out', 'Go Back'])
        ->and($dialog->filter('button')->first()->attr('type'))->toBe('button')
        ->and($dialog->filter('.button-group form[method="POST"]')->attr('method'))->toBe('POST')
        ->and($dialog->filter('.button-group form[method="POST"]')->attr('action'))->toBe(route('logout'))
        ->and($dialog->attr('data-failure-text'))->toBe('Your session has already ended. Copy anything you have typed, then sign in again.')
        ->and($dialog->filter('[data-session-timeout-failure]')->attr('hidden'))->not->toBeNull()
        // Go Back shows only with the failure text, and closes the dialog.
        ->and($dialog->filter('form[data-session-timeout-dismiss]')->attr('method'))->toBe('dialog')
        ->and($dialog->filter('form[data-session-timeout-dismiss]')->attr('hidden'))->not->toBeNull()
        ->and($dialog->filter('form[data-session-timeout-dismiss] button')->attr('type'))->toBe('submit')
        ->and($page->filter('meta[name="csrf-token"]')->attr('content'))->toBe(session()->token())
        ->and($page->filter('script[type="module"]')->each(fn (Crawler $script): string => (string) $script->attr('src')))
        ->toBe([asset('js/submit-once.js'), asset('js/focus-on-load.js'), asset('js/session-timeout.js')]);
})->group('f3');

// T-183 | Must | M4 | RC.11, D-32
// The same on the real screens, signed in as each role, the error pages
// included: the warning with the configured lifetime and the keep-alive URL,
// the CSRF meta tag holding the session's token, and session-timeout.js.
test('T-183 every signed-in screen renders the session time-out warning and the CSRF meta tag', function (string $email, string $uri, int $status) {
    config(['session.lifetime' => 45]);
    $this->seed(DatabaseSeeder::class);

    $response = $this->actingAs(User::query()->where('email', $email)->sole())->get($uri);

    $response->assertStatus($status);

    $page = new Crawler((string) $response->getContent());
    $dialog = $page->filter('dialog#session-timeout');

    expect($dialog)->toHaveCount(1)
        ->and($dialog->attr('data-lifetime-minutes'))->toBe('45')
        ->and($dialog->attr('data-keep-alive-url'))->toBe(route('session.keep-alive'))
        ->and($page->filter('meta[name="csrf-token"]'))->toHaveCount(1)
        ->and($page->filter('meta[name="csrf-token"]')->attr('content'))->toBe(session()->token())
        ->and($page->filter('script[type="module"]')->each(fn (Crawler $script): string => (string) $script->attr('src')))->toContain(asset('js/session-timeout.js'));
})->with([
    'requester, My Requests' => ['riley.requester@example.com', '/requests', 200],
    'requester, New Request' => ['riley.requester@example.com', '/requests/new', 200],
    'requester, a request' => ['riley.requester@example.com', '/requests/13', 200],
    'requester, Confirm Resolution' => ['riley.requester@example.com', '/requests/13/transitions/closed', 200],
    'requester, the 403 page' => ['riley.requester@example.com', '/requests/15/assignee/take-over', 403],
    'requester, the 404 page' => ['riley.requester@example.com', '/requests/2', 404],
    'agent, Request Queue' => ['avery.agent@example.com', '/requests', 200],
    'agent, a request' => ['avery.agent@example.com', '/requests/16', 200],
    'agent, Close Request' => ['avery.agent@example.com', '/requests/10/transitions/closed', 200],
    'agent, Take Over' => ['avery.agent@example.com', '/requests/15/assignee/take-over', 200],
    'agent, the 403 page' => ['avery.agent@example.com', '/requests/new', 403],
    'agent, the 404 page' => ['avery.agent@example.com', '/no-such-page', 404],
])->group('f3');

// T-183 | Must | M4 | RC.11, D-32
test('T-183 the time-out warning names the keep-alive URL only once its route exists', function () {
    if (! Route::has('session.keep-alive')) {
        expect((new Crawler((string) $this->get('/test-only/page/signed-in')->getContent()))
            ->filter('dialog#session-timeout')->attr('data-keep-alive-url'))->toBeNull();

        Route::middleware('web')->post('/test-only/session/keep-alive', fn () => response()->noContent())->name('session.keep-alive');
        app('router')->getRoutes()->refreshNameLookups();
    }

    $dialog = (new Crawler((string) $this->get('/test-only/page/signed-in')->getContent()))->filter('dialog#session-timeout');

    expect($dialog->attr('data-keep-alive-url'))->toBe(route('session.keep-alive'));
})->group('f3');

// T-183 | Must | M4 | RC.11, D-32
test('T-183 signed-out pages get neither the time-out warning nor the CSRF meta tag', function (string $uri) {
    $page = new Crawler((string) $this->get($uri)->getContent());

    expect($page->filter('#session-timeout'))->toHaveCount(0)
        ->and($page->filter('meta[name="csrf-token"]'))->toHaveCount(0)
        ->and($page->filter('script[type="module"]')->each(fn (Crawler $script): string => (string) $script->attr('src')))
        ->toBe([asset('js/submit-once.js'), asset('js/focus-on-load.js')]);
})->with([
    'app layout, signed out' => ['/test-only/page/guest'],
    'minimal layout' => ['/test-only/page/minimal'],
    'an error page' => ['/no-such-page'],
])->group('f3');

// T-183 | Must | M4 | RC.11, D-32
// The keep-alive half: Stay Signed In posts to POST /session/keep-alive, which
// answers 204 with nothing to cache while the session is alive. A guest never
// gets a 204, so the script shows its failure text instead of pretending the
// session was extended: the script's JSON request gets 401, a plain post goes
// to Sign In, and a GET is not a route.
test('T-183 POST /session/keep-alive returns 204 with Cache-Control no-store when signed in, and never 204 when signed out', function () {
    $user = User::factory()->requester()->create();

    $response = $this->actingAs($user)->post('/session/keep-alive');

    $response->assertNoContent();

    expect($response->getContent())->toBe('')
        ->and(explode(', ', (string) $response->headers->get('Cache-Control')))->toContain('no-store');

    // Signed out, the same calls never get a 204.
    auth()->logout();

    $this->postJson('/session/keep-alive', [], ['X-CSRF-TOKEN' => 'any'])->assertUnauthorized();
    $this->post('/session/keep-alive')->assertRedirect('/sign-in');
    $this->actingAs($user)->get('/session/keep-alive')->assertMethodNotAllowed();
})->group('f3');
