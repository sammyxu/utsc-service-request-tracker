<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\LayoutPages;
use Tests\Support\PageShell;

beforeEach(function () {
    LayoutPages::register([
        'guest' => LayoutPages::bare('layouts.app'),
        'requester' => LayoutPages::bare('layouts.app', ['viewer' => LayoutPages::REQUESTER, 'navCurrent' => 'requests.index']),
        'agent' => LayoutPages::bare('layouts.app', ['viewer' => LayoutPages::AGENT, 'navCurrent' => 'requests.index', 'navCurrentIsPage' => false]),
        'minimal' => LayoutPages::bare('layouts.minimal', ['width' => 'sign-in']),
        'form' => [LayoutPages::FORM_PAGE, ['viewer' => LayoutPages::REQUESTER]],
    ]);

    Route::middleware('web')->group(function () {
        Route::get('/test-only/denied', fn () => abort(403, 'Only agents can assign requests.'));
        Route::get('/test-only/page-expired', fn () => abort(419));
        Route::get('/test-only/throttled', fn () => abort(429));
        Route::post('/test-only/post-only', fn () => 'never shown');
        Route::get('/test-only/unavailable', fn () => abort(503));
        Route::get('/test-only/unauthorized', fn () => abort(401));
        Route::get('/test-only/payment-required', fn () => abort(402));
    });
    Route::get('/test-only/server-error', fn () => throw new RuntimeException('Not for the page'));
});

// T-151 | Should | M4 | RC.11, RG.10, R1.4
// The shell every page shares (Tests\Support\PageShell): the error pages and
// the two layouts. Each screen's own test file checks its pages the same way,
// under its own T-151 test.
test('T-151 the page shell is in place on each page', function (string $uri, int $status, string $title, ?array $viewer) {
    PageShell::assert($this->get($uri), $status, $title, $viewer);
})->with([
    '403' => ['/test-only/denied', 403, 'Access Denied', null],
    '404' => ['/no-such-page', 404, 'Page Not Found', null],
    '419' => ['/test-only/page-expired', 419, 'Page Expired', null],
    '429' => ['/test-only/throttled', 429, 'Too Many Attempts', null],
    'other 4xx' => ['/test-only/post-only', 405, 'Request Not Completed', null],
    '401' => ['/test-only/unauthorized', 401, 'Request Not Completed', null],
    '402' => ['/test-only/payment-required', 402, 'Request Not Completed', null],
    '500' => ['/test-only/server-error', 500, 'Something Went Wrong', null],
    '503' => ['/test-only/unavailable', 503, 'Temporarily Unavailable', null],
    'app layout, signed out' => ['/test-only/page/guest', 200, 'Example Page', null],
    'app layout, requester' => ['/test-only/page/requester', 200, 'Example Page', LayoutPages::REQUESTER],
    'app layout, agent' => ['/test-only/page/agent', 200, 'Example Page', LayoutPages::AGENT],
    'minimal layout' => ['/test-only/page/minimal', 200, 'Example Page', null],
    'every kind of control' => ['/test-only/page/form', 200, 'Example Page', LayoutPages::REQUESTER],
])->group('f1', 'f3');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
test('T-151 the header shows the role navigation, the current item and the user block', function (string $page, array $items, ?string $current, bool $currentIsPage, string $user) {
    $response = $this->get('/test-only/page/'.$page);
    $header = (new Crawler((string) $response->getContent()))->filter('header');

    expect($header->filter('nav[aria-label="Main"] a')->each(fn (Crawler $a): string => $a->text()))->toBe($items)
        ->and($header->filter('.site-header__who')->text())->toBe($user)
        ->and($header->filter('form button')->text())->toBe('Sign Out')
        ->and($header->filter('form')->attr('method'))->toBe('POST');

    $marked = $header->filter('nav a[aria-current="page"], nav a.is-current');

    expect($marked->count())->toBe($current === null ? 0 : 1);

    if ($current !== null) {
        expect($marked->text())->toBe($current)
            ->and($marked->attr('aria-current'))->toBe($currentIsPage ? 'page' : null);
    }
})->with([
    'requester on My Requests' => ['requester', ['My Requests', 'New Request'], 'My Requests', true, 'Riley Requester | , Requester'],
    'agent below Request Queue' => ['agent', ['Request Queue'], 'Request Queue', false, 'Avery Agent | , Agent'],
])->group('f1', 'f3');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
test('T-151 signed-out pages show the product name and no navigation or user block', function (string $uri) {
    $header = (new Crawler((string) $this->get($uri)->getContent()))->filter('header');

    expect($header->filter('a')->each(fn (Crawler $a): string => $a->text()))->toBe(['Campus IT Service Request Tracker'])
        ->and($header->filter('nav'))->toHaveCount(0)
        ->and($header->filter('form'))->toHaveCount(0);
})->with([
    'app layout' => ['/test-only/page/guest'],
    'minimal layout' => ['/test-only/page/minimal'],
    'an error page' => ['/no-such-page'],
])->group('f1', 'f3');

// T-151 | Should | M4 | RC.11, RG.10, R1.4, R2.6
// While an error summary shows, the title starts with "Error: ", the summary
// links each message to its field in field order, and each failing control
// says so: aria-invalid, and the hint then the error in aria-describedby.
test('T-151 the title, error summary and controls show the errors', function () {
    // Sessions use JSON serialization (SD-26), so the error bag travels as arrays,
    // as Laravel stores it after a failed validation.
    $errors = ['default' => ['format' => ':message', 'messages' => [
        'state' => ['Choose a valid state.'],
        'category' => ['Select a category.'],
        'title' => ['Title must be at least 5 characters.'],
    ]]];

    $response = $this->withSession(['errors' => $errors, '_old_input' => ['title' => 'Help', 'category' => ['not', 'a', 'string']]])
        ->get('/test-only/page/form');

    $page = new Crawler((string) $response->getContent());
    $summary = $page->filter('main > .error-summary');

    expect($page->filter('title')->text())->toBe('Error: Example Page | Campus IT Service Request Tracker')
        ->and($page->filter('main > *')->first()->attr('class'))->toBe('error-summary')
        ->and($summary->attr('role'))->toBe('alert')
        ->and($summary->attr('tabindex'))->toBe('-1')
        ->and($summary->attr('autofocus'))->not->toBeNull()
        ->and($summary->filter('h2')->text())->toBe('There Is a Problem')
        ->and($summary->filter('a')->each(fn (Crawler $a): array => [$a->attr('href'), $a->text()]))->toBe([
            ['#title', 'Title must be at least 5 characters.'],
            ['#category-hardware', 'Select a category.'],
            ['#state', 'Choose a valid state.'],
        ]);

    // The text input keeps the typed string; the error sits between the hint and the input.
    $title = $page->filter('#title');

    expect($title->attr('value'))->toBe('Help')
        ->and($title->attr('aria-invalid'))->toBe('true')
        ->and($title->attr('aria-describedby'))->toBe('title-hint title-error')
        ->and($page->filter('#title-error')->text())->toBe('Error: Title must be at least 5 characters.')
        ->and($page->filter('#title-error .visually-hidden')->text())->toBe('Error:')
        ->and($page->filter('label[for="title"] ~ *')->each(fn (Crawler $next): string => (string) $next->attr('id')))->toBe(['title-hint', 'title-error', 'title']);

    // A field without an error is not marked.
    expect($page->filter('#description')->attr('aria-invalid'))->toBeNull()
        ->and($page->filter('#description')->attr('aria-describedby'))->toBe('description-hint');

    // A radio group's error belongs to its fieldset; an old value that is not a string selects nothing.
    $fieldset = $page->filter('fieldset');

    expect($fieldset->attr('aria-describedby'))->toBe('category-hint category-error')
        ->and($fieldset->filter('legend')->text())->toBe('Category')
        ->and($fieldset->filter('#category-error')->text())->toBe('Error: Select a category.')
        ->and($fieldset->filter('input[type="radio"]')->each(fn (Crawler $radio): string => (string) $radio->attr('id')))->toBe(['category-hardware', 'category-account-access'])
        ->and($fieldset->filter('input[checked]'))->toHaveCount(0);
})->group('f1', 'f3');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
// The environment banner (Should): first in the header on both layouts, error
// pages included, and only when demo features are on and the environment is
// local, the same two guards as the Demo Accounts panel (D-24).
test('T-151 the environment banner shows first in the header only locally with demo features on', function (bool $flag, string $environment, bool $shown) {
    config(['demo.show_accounts' => $flag]);
    $this->app->detectEnvironment(fn (): string => $environment);

    foreach (['/test-only/page/requester', '/test-only/page/minimal', '/test-only/denied', '/no-such-page', '/test-only/server-error'] as $uri) {
        $header = (new Crawler((string) $this->get($uri)->getContent()))->filter('header');
        $banner = $header->filter('.environment-banner');

        expect($banner)->toHaveCount($shown ? 1 : 0, "Banner on {$uri}");

        if ($shown) {
            expect(visibleText($banner))->toBe('Demo environment | All people and requests are fictional')
                ->and($header->children()->first()->attr('class'))->toBe('environment-banner')
                ->and($banner->filter('a, button, [tabindex]'))->toHaveCount(0);
        }
    }
})->with([
    'local with the flag on' => [true, 'local', true],
    'local with the flag off' => [false, 'local', false],
    'testing with the flag on' => [true, 'testing', false],
    'production with the flag on' => [true, 'production', false],
])->group('f1', 'f3');
