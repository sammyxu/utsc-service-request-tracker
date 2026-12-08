<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\LayoutPages;
use Tests\Support\PageShell;
use Tests\Support\RequestLists;

/*
| S2 My Requests in the browser (F03): GET /requests for a requester. Test data
| comes through the actions; the clock is frozen so the Toronto times are
| exact (1 Dec 2026, 2:00 p.m. UTC is 9:00 a.m. in Toronto).
*/

// T-136 | Must | M4 | R3.1, R3.5, RG.5
test('T-136 my requests lists only the requester\'s own requests in the eight columns', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $robin = User::factory()->requester()->create(['name' => 'Robin Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);

    $this->travelTo('2026-12-01 14:00:00');
    $printer = submitRequest($riley, 'The printer on the third floor jams');
    $this->travel(5)->minutes();
    $calendar = submitRequest($robin, 'Robin cannot open the shared calendar');
    $this->travel(5)->minutes();
    $wifi = submitRequest($riley, 'My laptop will not connect to the Wi-Fi');
    $this->travel(1)->hour();
    transition($printer, $avery, ServiceRequestState::InProgress);

    $page = html($this->actingAs($riley)->get('/requests')->assertOk());

    expect($page->filter('h1')->text())->toBe('My Requests')
        ->and($page->filter('caption')->text())->toBe('Requests Submitted by Riley Requester')
        ->and(RequestLists::headers($page))->toBe(['Number', 'Title', 'State', 'Priority', 'Requester', 'Assigned Agent', 'Submitted', 'Last Updated'])
        ->and($page->filter('thead th[aria-sort]')->each(fn (Crawler $th): array => [$th->text(), $th->attr('aria-sort')]))->toBe([['Last Updated', 'descending']])
        ->and(RequestLists::summary($page))->toBe('Showing 1 to 2 of 2 requests | Newest activity first')
        ->and($page->filter('table')->attr('aria-describedby'))->toBe('requests-summary');

    // Newest activity first: starting work on the printer request moved it to the top.
    expect(RequestLists::rows($page))->toBe([
        [$printer->number, 'The printer on the third floor jams', 'In Progress', 'High', 'Riley Requester (you)', 'Avery Agent', '1 Dec 2026, 9:00 a.m.', '1 Dec 2026, 10:10 a.m.'],
        [$wifi->number, 'My laptop will not connect to the Wi-Fi', 'New', 'High', 'Riley Requester (you)', 'Unassigned', '1 Dec 2026, 9:10 a.m.', '1 Dec 2026, 9:10 a.m.'],
    ]);

    // The title is the row's only link, in its row header; dates carry the UTC instant.
    $first = $page->filter('tbody tr')->first();

    expect($first->filter('a')->count())->toBe(1)
        ->and($first->filter('th[scope="row"] a')->attr('href'))->toBe(route('requests.show', $printer))
        ->and($first->filter('time')->each(fn (Crawler $time): ?string => $time->attr('datetime')))->toBe(['2026-12-01T14:00:00Z', '2026-12-01T15:10:00Z'])
        ->and($page->filter('tbody .table__meta'))->toHaveCount(0);

    // The New Request link beside the heading; nothing of Robin's.
    expect(RequestLists::linkTargets($page, 'New Request'))->toBe([route('requests.create')])
        ->and($page->filter('main')->text())->not->toContain('Robin')
        ->and($page->filter('main')->text())->not->toContain($calendar->title)
        ->and($page->filter('main')->text())->not->toContain($calendar->number);

    // Positive control: Robin sees exactly his own request.
    $robins = html($this->actingAs($robin)->get('/requests')->assertOk());

    expect(RequestLists::numbers($robins))->toBe([$calendar->number])
        ->and($robins->filter('caption')->text())->toBe('Requests Submitted by Robin Requester')
        ->and(RequestLists::summary($robins))->toBe('Showing 1 to 1 of 1 request | Newest activity first');
})->group('f3');

// T-136 | Must | M4 | R3.1, R3.5, RG.5
// The seeded lists as S2 draws them, timed as if seeded at 4:30 p.m. on 6 Dec 2026.
test('T-136 my requests shows each seeded requester their own ten requests, newest activity first', function () {
    $this->travelTo('2026-12-06 21:30:00');
    $this->seed(DatabaseSeeder::class);

    $riley = User::query()->where('email', 'riley.requester@example.com')->sole();
    $robin = User::query()->where('email', 'robin.requester@example.com')->sole();
    $rileys = ['SR-0020', 'SR-0013', 'SR-0017', 'SR-0015', 'SR-0009', 'SR-0011', 'SR-0003', 'SR-0005', 'SR-0007', 'SR-0001'];

    $page = html($this->actingAs($riley)->get('/requests')->assertOk());

    expect(RequestLists::numbers($page))->toBe($rileys)
        ->and(RequestLists::summary($page))->toBe('Showing 1 to 10 of 10 requests | Newest activity first')
        ->and($page->filter('nav[aria-label="Pagination"]'))->toHaveCount(0)
        ->and(array_slice(RequestLists::rows($page), 0, 3))->toBe([
            ['SR-0020', 'My laptop will not connect to the Wi-Fi', 'New', 'High', 'Riley Requester (you)', 'Unassigned', '6 Dec 2026, 2:30 p.m.', '6 Dec 2026, 2:30 p.m.'],
            ['SR-0013', 'Question about recycling an old desktop computer', 'Resolved', 'Low', 'Riley Requester (you)', 'Alex Agent', '29 Nov 2026, 11:20 a.m.', '5 Dec 2026, 10:45 a.m.'],
            ['SR-0017', 'Sign-in code never arrives on my phone', 'New', 'High', 'Riley Requester (you)', 'Avery Agent', '3 Dec 2026, 8:30 a.m.', '3 Dec 2026, 9:00 a.m.'],
        ]);

    $robins = RequestLists::numbers(html($this->actingAs($robin)->get('/requests')->assertOk()));

    expect($robins)->toHaveCount(10)
        ->and(array_intersect($robins, $rileys))->toBe([]);
})->group('f3');

// T-136 | Must | M4 | R3.1, R3.5, RG.5
// Totals and pages count only the requester's own requests (R3.1): Robin's
// two, submitted last, would head an unscoped list.
test('T-136 my requests counts and pages only the requester\'s own requests', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $robin = User::factory()->requester()->create(['name' => 'Robin Requester']);

    $this->travelTo('2026-12-01 14:00:00');
    $mine = [];

    foreach (range(1, 16) as $count) {
        $mine[] = submitRequest($riley, "Riley's request number {$count}")->number;
        $this->travel(1)->minutes();
    }

    submitRequest($robin, 'Robin cannot open the shared calendar');
    submitRequest($robin, 'Robin needs a new keyboard');
    $newestFirst = array_reverse($mine);

    $first = html($this->actingAs($riley)->get('/requests')->assertOk());

    expect(RequestLists::numbers($first))->toBe(array_slice($newestFirst, 0, 15))
        ->and(RequestLists::summary($first))->toBe('Showing 1 to 15 of 16 requests | Newest activity first')
        ->and($first->filter('title')->text())->toBe('My Requests | Campus IT Service Request Tracker')
        ->and($first->filter('nav[aria-label="Pagination"] li')->each(fn (Crawler $item): string => $item->text()))->toBe(['Previous', 'Page 1 of 2', 'Next'])
        ->and($first->filter('nav[aria-label="Pagination"] [aria-current="page"]')->text())->toBe('Page 1 of 2')
        ->and($first->filter('nav[aria-label="Pagination"] span.pagination__inactive')->text())->toBe('Previous')
        ->and($first->filter('nav[aria-label="Pagination"] a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]))->toBe([['Next', route('requests.index', ['page' => 2])]]);

    $second = html($this->actingAs($riley)->get('/requests?page=2')->assertOk());

    expect(RequestLists::numbers($second))->toBe([$mine[0]])
        ->and(RequestLists::summary($second))->toBe('Showing 16 to 16 of 16 requests | Newest activity first')
        ->and($second->filter('title')->text())->toBe('My Requests | Page 2 of 2 | Campus IT Service Request Tracker')
        ->and($second->filter('h1')->text())->toBe('My Requests')
        ->and($second->filter('nav[aria-label="Pagination"] a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]))->toBe([['Previous', route('requests.index', ['page' => 1])]])
        ->and($second->filter('nav[aria-label="Pagination"] span.pagination__inactive')->text())->toBe('Next');
})->group('f3');

// T-136 | Must | M4 | R3.1, R3.5, RG.5
// My Requests has no filter form (S2), so the queue's filters in the address
// are ignored: the requester sees all of their own requests, and only theirs.
test('T-136 my requests ignores the queue filters in the address', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $robin = User::factory()->requester()->create(['name' => 'Robin Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);

    $this->travelTo('2026-12-01 14:00:00');
    $new = submitRequest($riley, 'A request that stays new');
    $this->travel(5)->minutes();
    $started = transition(submitRequest($riley, 'A request in progress'), $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    submitRequest($robin, 'Robin cannot open the shared calendar');

    $page = html($this->actingAs($riley)->get('/requests?state=new&assigned=unassigned')->assertOk());

    expect(RequestLists::numbers($page))->toBe([$started->number, $new->number])
        ->and($page->filter('title')->text())->toBe('My Requests | Campus IT Service Request Tracker')
        ->and(RequestLists::summary($page))->toBe('Showing 1 to 2 of 2 requests | Newest activity first')
        ->and($page->filter('main form[method="GET"], #state, #assigned'))->toHaveCount(0)
        ->and(RequestLists::linkTargets($page, 'Clear Filters'))->toBe([]);
})->group('f3');

// T-136 | Must | M4 | R3.1, R3.5, RG.5
// My Requests reads only the page, so Next and Previous carry only the page:
// the queue's filters, per_page and any other parameter in the address are
// never carried into them.
test('T-136 my requests keeps the values it ignores out of its pagination links', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);

    foreach (range(1, 16) as $count) {
        submitRequest($riley, "Riley's request number {$count}");
    }

    $ignored = ['state' => 'new', 'assigned' => 'unassigned', 'per_page' => '5', 'requester_id' => '999'];
    $links = fn (Crawler $page): array => $page->filter('nav[aria-label="Pagination"] a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]);

    $first = html($this->actingAs($riley)->get(route('requests.index', $ignored))->assertOk());

    expect(RequestLists::numbers($first))->toHaveCount(15)
        ->and($links($first))->toBe([['Next', route('requests.index', ['page' => 2])]]);

    $second = html($this->actingAs($riley)->get(route('requests.index', [...$ignored, 'page' => 2]))->assertOk());

    expect(RequestLists::numbers($second))->toHaveCount(1)
        ->and($links($second))->toBe([['Previous', route('requests.index', ['page' => 1])]]);
})->group('f3');

// T-137 | Could | M4 | R3.8
test('T-137 my requests shows the empty state to a requester with no requests', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $robin = User::factory()->requester()->create(['name' => 'Robin Requester']);
    submitRequest($robin, 'Robin cannot open the shared calendar');

    $page = html($this->actingAs($riley)->get('/requests')->assertOk());
    $empty = $page->filter('main .empty-state');

    expect($page->filter('h1')->text())->toBe('My Requests')
        ->and($empty)->toHaveCount(1)
        ->and($empty->filter('h2')->text())->toBe('No Requests Yet')
        ->and($empty->filter('p')->first()->text())->toBe('When you submit a request, it will appear here so you can follow its progress.')
        ->and($empty->filter('a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]))->toBe([['New Request', route('requests.create')]]);

    // The empty state replaces the caption, the summary line and the table, and
    // the New Request link beside the heading hides, so the page body has one.
    expect($page->filter('main table'))->toHaveCount(0)
        ->and($page->filter('#requests-caption, #requests-summary'))->toHaveCount(0)
        ->and($page->filter('main .page-header a'))->toHaveCount(0)
        ->and(RequestLists::linkTargets($page, 'New Request'))->toBe([route('requests.create')]);

    // Positive control: a requester with a request gets the table and no empty state.
    $robins = html($this->actingAs($robin)->get('/requests')->assertOk());

    expect($robins->filter('main .empty-state'))->toHaveCount(0)
        ->and($robins->filter('main table'))->toHaveCount(1)
        ->and($robins->filter('main .page-header a')->text())->toBe('New Request');
})->group('f3');

// T-137 | Could | M4 | R3.8
// A page number past the end of a list that has requests (a bookmark, or a list
// that shrank) is not an empty list: it says where the list ends and links there.
test('T-137 a page past the end of my requests says where the list ends and links to its last page', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    submitRequest($riley, 'The printer on the third floor jams');
    submitRequest($riley, 'My laptop will not connect to the Wi-Fi');

    $page = html($this->actingAs($riley)->get('/requests?page=3')->assertOk());
    $empty = $page->filter('main .empty-state');

    expect($page->filter('title')->text())->toBe('My Requests | Page 3 of 1 | Campus IT Service Request Tracker')
        ->and($empty->filter('h2')->text())->toBe('No Requests on This Page')
        ->and($empty->filter('p')->first()->text())->toBe('This list ends on page 1.')
        ->and($empty->filter('a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]))->toBe([['Go to Page 1', route('requests.index', ['page' => 1])]])
        ->and($page->filter('main table'))->toHaveCount(0)
        ->and($page->filter('nav[aria-label="Pagination"]'))->toHaveCount(0)
        ->and($page->filter('main .page-header a')->text())->toBe('New Request')
        ->and($page->filter('main')->text())->not->toContain('No Requests Yet');

    // The link carries only the page: values My Requests ignores stay out of it.
    $ignoring = html($this->actingAs($riley)->get('/requests?state=new&per_page=5&requester_id=999&page=3')->assertOk());

    expect($ignoring->filter('main .empty-state a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]))->toBe([['Go to Page 1', route('requests.index', ['page' => 1])]]);

    // Positive control: the last page itself lists the requests.
    expect(RequestLists::numbers(html($this->actingAs($riley)->get('/requests?page=1')->assertOk())))->toBe(['SR-0002', 'SR-0001']);
})->group('f3');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
test('T-151 the page shell is in place on my requests', function (int $requests, string $query, string $title) {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);

    for ($count = 1; $count <= $requests; $count++) {
        submitRequest($riley, "Riley's request number {$count}");
    }

    PageShell::assert($this->actingAs($riley)->get('/requests'.$query), 200, $title, LayoutPages::REQUESTER);
})->with([
    'with requests' => [2, '', 'My Requests'],
    'on page 2' => [16, '?page=2', 'My Requests | Page 2 of 2'],
    'with no requests' => [0, '', 'My Requests'],
    'past the end' => [1, '?page=2', 'My Requests | Page 2 of 1'],
])->group('f1', 'f3', 'f10');
