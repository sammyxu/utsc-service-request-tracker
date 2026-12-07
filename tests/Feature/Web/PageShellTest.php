<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\LayoutPages;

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
// The shell every page shares. The screens add their own pages to this
// dataset as they are built (S1 to S7); these are the pages that exist so far.
test('T-151 the page shell is in place on each page', function (string $uri, int $status, string $title) {
    $response = $this->get($uri);

    $response->assertStatus($status);

    $page = new Crawler((string) $response->getContent());

    // Language, title pattern and one H1.
    expect($page->filter('html')->attr('lang'))->toBe('en-CA')
        ->and($page->filter('title')->text())->toBe($title.' | Campus IT Service Request Tracker')
        ->and($page->filter('h1'))->toHaveCount(1);

    // The skip link is the first element in <body> and targets <main>.
    $first = $page->filter('body > *')->first();

    expect($first->nodeName())->toBe('a')
        ->and($first->attr('href'))->toBe('#main')
        ->and($first->text())->toBe('Skip to Main Content')
        ->and($page->filter('main'))->toHaveCount(1)
        ->and($page->filter('main')->attr('id'))->toBe('main')
        ->and($page->filter('main')->attr('tabindex'))->toBe('-1');

    // Every control is labelled, and every button names itself.
    $page->filter('input:not([type="hidden"]), select, textarea')->each(function (Crawler $control) use ($page): void {
        $id = (string) $control->attr('id');

        expect($id)->not->toBe('')
            ->and($page->filter('label[for="'.$id.'"]')->count())->toBe(1, "No label for #{$id}");
    });

    $page->filter('button')->each(fn (Crawler $button) => expect(trim($button->text()))->not->toBe(''));

    // Table headers carry their scope.
    $page->filter('th')->each(fn (Crawler $th) => expect($th->attr('scope'))->toBeIn(['col', 'row']));

    // Ids are unique, so labels, hints and summary links point at one element.
    $ids = $page->filter('[id]')->each(fn (Crawler $element): string => (string) $element->attr('id'));

    expect($ids)->toBe(array_values(array_unique($ids)));

    // Inline items render through <x-meta>: a visible " | " hidden from screen
    // readers, and a visually hidden comma they read as a pause.
    $separators = $page->filter('.sep');

    expect($separators->count())->toBeGreaterThan(0);

    $separators->each(function (Crawler $separator): void {
        expect($separator->filter('[aria-hidden="true"]')->html())->toBe(' | ')
            ->and($separator->filter('.visually-hidden')->html())->toBe(', ');
    });

    expect($page->filter('footer')->text())->toBe('Campus IT Service Request Tracker | , All times are Eastern Time (Toronto)');
})->with([
    '403' => ['/test-only/denied', 403, 'Access Denied'],
    '404' => ['/no-such-page', 404, 'Page Not Found'],
    '419' => ['/test-only/page-expired', 419, 'Page Expired'],
    '429' => ['/test-only/throttled', 429, 'Too Many Attempts'],
    'other 4xx' => ['/test-only/post-only', 405, 'Request Not Completed'],
    '401' => ['/test-only/unauthorized', 401, 'Request Not Completed'],
    '402' => ['/test-only/payment-required', 402, 'Request Not Completed'],
    '500' => ['/test-only/server-error', 500, 'Something Went Wrong'],
    '503' => ['/test-only/unavailable', 503, 'Temporarily Unavailable'],
    'app layout, signed out' => ['/test-only/page/guest', 200, 'Example Page'],
    'app layout, requester' => ['/test-only/page/requester', 200, 'Example Page'],
    'app layout, agent' => ['/test-only/page/agent', 200, 'Example Page'],
    'minimal layout' => ['/test-only/page/minimal', 200, 'Example Page'],
    'every kind of control' => ['/test-only/page/form', 200, 'Example Page'],
])->group('f3');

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
])->group('f3');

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
])->group('f3');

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
})->group('f3');
