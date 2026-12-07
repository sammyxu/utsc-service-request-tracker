<?php

declare(strict_types=1);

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
        ->toBe([asset('js/submit-once.js'), asset('js/session-timeout.js')]);
})->group('f3');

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
        ->toBe([asset('js/submit-once.js')]);
})->with([
    'app layout, signed out' => ['/test-only/page/guest'],
    'minimal layout' => ['/test-only/page/minimal'],
    'an error page' => ['/no-such-page'],
])->group('f3');
