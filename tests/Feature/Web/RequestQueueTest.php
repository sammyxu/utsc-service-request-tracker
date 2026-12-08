<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\LayoutPages;
use Tests\Support\PageShell;
use Tests\Support\RequestLists;

/*
| S5 Request Queue in the browser (F03): GET /requests for an agent, with the
| State and Assigned To filters. Test data comes through the actions; the
| clock is frozen so the Toronto times are exact (1 Dec 2026, 2:00 p.m. UTC is
| 9:00 a.m. in Toronto). The state codes and labels are written out here, not
| read from the application (06, Lifecycle-Dependent Rows).
*/

// T-142 | Must | M4 | R3.3, R3.5, RG.6
test('T-142 the request queue lists every request with its requester, and unassigned when no agent holds it', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $robin = User::factory()->requester()->create(['name' => 'Robin Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $alex = User::factory()->agent()->create(['name' => 'Alex Agent']);

    $this->travelTo('2026-12-01 14:00:00');
    $wifi = submitRequest($riley, 'My laptop will not connect to the Wi-Fi');
    $this->travel(5)->minutes();
    $drive = submitRequest($robin, 'I need access to a shared drive');
    $this->travel(5)->minutes();
    assignToMe($drive, $avery);
    $this->travel(5)->minutes();
    $projector = submitRequest($riley, 'The projector in room 210 flickers');
    $this->travel(5)->minutes();
    transition($projector, $alex, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    transition($projector, $alex, ServiceRequestState::Resolved, 'Replaced the lamp.');
    $this->travel(5)->minutes();
    transition($projector, $riley, ServiceRequestState::Closed);

    $page = html($this->actingAs($avery)->get('/requests')->assertOk());

    expect($page->filter('h1')->text())->toBe('Request Queue')
        ->and($page->filter('caption')->text())->toBe('Requests')
        ->and(RequestLists::headers($page))->toBe(['Number', 'Title', 'State', 'Priority', 'Requester', 'Assigned Agent', 'Submitted', 'Last Updated'])
        ->and($page->filter('thead th[aria-sort]')->each(fn (Crawler $th): array => [$th->text(), $th->attr('aria-sort')]))->toBe([['Last Updated', 'descending']])
        ->and(RequestLists::summary($page))->toBe('Showing 1 to 3 of 3 requests | State: All States | Assigned To: Anyone | Newest activity first');

    // Every requester's requests, the Closed one included, newest activity first.
    expect(RequestLists::rows($page))->toBe([
        [$projector->number, 'The projector in room 210 flickers', 'Closed', 'High', 'Riley Requester', 'Alex Agent', '1 Dec 2026, 9:15 a.m.', '1 Dec 2026, 9:30 a.m.'],
        [$drive->number, 'I need access to a shared drive', 'New', 'High', 'Robin Requester', 'Avery Agent (you)', '1 Dec 2026, 9:05 a.m.', '1 Dec 2026, 9:10 a.m.'],
        [$wifi->number, 'My laptop will not connect to the Wi-Fi', 'New', 'High', 'Riley Requester', 'Unassigned', '1 Dec 2026, 9:00 a.m.', '1 Dec 2026, 9:00 a.m.'],
    ])
        ->and(RequestLists::categories($page))->toBe(['Network', 'Network', 'Network'])
        ->and($page->filter('tbody th[scope="row"] a')->each(fn (Crawler $link): ?string => $link->attr('href')))->toBe([
            route('requests.show', $projector), route('requests.show', $drive), route('requests.show', $wifi),
        ]);

    // Agents get no New Request link, and emails appear only on the detail page.
    expect($page->filter('a[href="'.route('requests.create').'"]'))->toHaveCount(0)
        ->and($page->filter('main')->html())->not->toContain('@example.com');

    // Positive control: a requester's /requests is My Requests, without Robin's request.
    $rileys = html($this->actingAs($riley)->get('/requests')->assertOk());

    expect($rileys->filter('h1')->text())->toBe('My Requests')
        ->and(RequestLists::numbers($rileys))->toBe([$projector->number, $wifi->number]);
})->group('f3');

// T-142 | Must | M4 | R3.3, R3.5, RG.6
// The seeded queue as S5 draws it, timed as if seeded at 4:30 p.m. on 6 Dec 2026.
test('T-142 the request queue pages through every seeded request, newest activity first', function () {
    $this->travelTo('2026-12-06 21:30:00');
    $this->seed(DatabaseSeeder::class);
    $avery = User::query()->where('email', 'avery.agent@example.com')->sole();

    $first = html($this->actingAs($avery)->get('/requests')->assertOk());

    expect(RequestLists::numbers($first))->toBe(['SR-0020', 'SR-0019', 'SR-0013', 'SR-0008', 'SR-0018', 'SR-0017', 'SR-0012', 'SR-0016', 'SR-0014', 'SR-0015', 'SR-0009', 'SR-0011', 'SR-0003', 'SR-0010', 'SR-0005'])
        ->and(RequestLists::summary($first))->toBe('Showing 1 to 15 of 20 requests | State: All States | Assigned To: Anyone | Newest activity first')
        ->and(array_slice(RequestLists::rows($first), 0, 2))->toBe([
            ['SR-0020', 'My laptop will not connect to the Wi-Fi', 'New', 'High', 'Riley Requester', 'Unassigned', '6 Dec 2026, 2:30 p.m.', '6 Dec 2026, 2:30 p.m.'],
            ['SR-0019', 'I need access to a shared drive', 'New', 'Medium', 'Robin Requester', 'Unassigned', '6 Dec 2026, 11:30 a.m.', '6 Dec 2026, 11:30 a.m.'],
        ])
        ->and(array_slice(RequestLists::categories($first), 0, 2))->toBe(['Network', 'Account & Access'])
        ->and($first->filter('nav[aria-label="Pagination"] li')->each(fn (Crawler $item): string => $item->text()))->toBe(['Previous', 'Page 1 of 2', 'Next'])
        ->and($first->filter('nav[aria-label="Pagination"] a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]))->toBe([['Next', route('requests.index', ['page' => 2])]]);

    $second = html($this->actingAs($avery)->get('/requests?page=2')->assertOk());

    expect(RequestLists::numbers($second))->toBe(['SR-0006', 'SR-0007', 'SR-0004', 'SR-0002', 'SR-0001'])
        ->and(RequestLists::summary($second))->toBe('Showing 16 to 20 of 20 requests | State: All States | Assigned To: Anyone | Newest activity first')
        ->and($second->filter('title')->text())->toBe('Request Queue | Page 2 of 2 | Campus IT Service Request Tracker')
        ->and($second->filter('nav[aria-label="Pagination"] [aria-current="page"]')->text())->toBe('Page 2 of 2')
        ->and($second->filter('nav[aria-label="Pagination"] a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]))->toBe([['Previous', route('requests.index', ['page' => 1])]]);
})->group('f3');

// T-142 | Must | M4 | R3.3, R3.5, RG.6
test('T-142 the request queue says so when there are no requests yet', function () {
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);

    $page = html($this->actingAs($avery)->get('/requests')->assertOk());
    $empty = $page->filter('main .empty-state');

    expect($empty->filter('h2')->text())->toBe('No Requests Yet')
        ->and($empty->filter('p')->text())->toBe('New requests from campus users will appear here.')
        ->and($empty->filter('a'))->toHaveCount(0)
        ->and($page->filter('main table'))->toHaveCount(0)
        ->and($page->filter('main form #state'))->toHaveCount(1)
        ->and(RequestLists::linkTargets($page, 'Clear Filters'))->toBe([]);

    // Positive control: once a request exists, the table replaces the empty state.
    submitRequest(User::factory()->requester()->create());

    $listed = html($this->actingAs($avery)->get('/requests')->assertOk());

    expect($listed->filter('main .empty-state'))->toHaveCount(0)
        ->and(RequestLists::numbers($listed))->toBe(['SR-0001']);
})->group('f3');

// T-143 | Must | M4 | R3.4
test('T-143 the filter form offers all states and each of the five states, and anyone, me or unassigned', function () {
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    submitRequest(User::factory()->requester()->create());

    $page = html($this->actingAs($avery)->get('/requests')->assertOk());
    $form = $page->filter('main form');

    expect($form)->toHaveCount(1)
        ->and($form->attr('method'))->toBe('get')
        ->and($form->attr('action'))->toBe(route('requests.index'))
        ->and($form->attr('aria-labelledby'))->toBe('queue-filters-title')
        ->and($form->filter('h2#queue-filters-title')->text())->toBe('Filter Requests');

    expect($form->filter('label[for="state"]')->text())->toBe('State')
        ->and(RequestLists::options($form, '#state'))->toBe([
            ['', 'All States'],
            ['new', 'New'],
            ['in_progress', 'In Progress'],
            ['on_hold', 'On Hold'],
            ['resolved', 'Resolved'],
            ['closed', 'Closed'],
        ])
        ->and(RequestLists::selected($form, '#state'))->toBe([''])
        ->and($form->filter('label[for="assigned"]')->text())->toBe('Assigned To')
        ->and(RequestLists::options($form, '#assigned'))->toBe([['', 'Anyone'], ['me', 'Me'], ['unassigned', 'Unassigned']])
        ->and(RequestLists::selected($form, '#assigned'))->toBe(['']);

    // Only Apply Filters submits; a GET form carries no token; no Clear Filters while unfiltered.
    expect($form->filter('button')->each(fn (Crawler $button): array => [$button->text(), $button->attr('type')]))->toBe([['Apply Filters', 'submit']])
        ->and($form->filter('input'))->toHaveCount(0)
        ->and($form->filter('select[onchange], select[data-submit]'))->toHaveCount(0)
        ->and(RequestLists::linkTargets($page, 'Clear Filters'))->toBe([]);
})->group('f3');

// T-143 | Must | M4 | R3.4
test('T-143 the state filter lists only requests in that state and keeps the applied value', function (string $code, string $label) {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $this->travelTo('2026-12-01 14:00:00');

    // One request in each state, built through the actions.
    $inState = ['new' => submitRequest($riley, 'A request that stays new')];

    $inState['in_progress'] = submitRequest($riley, 'A request in progress');
    transition($inState['in_progress'], $avery, ServiceRequestState::InProgress);

    $inState['on_hold'] = submitRequest($riley, 'A request on hold');
    transition($inState['on_hold'], $avery, ServiceRequestState::InProgress);
    transition($inState['on_hold'], $avery, ServiceRequestState::OnHold, 'Waiting for a part.');

    $inState['resolved'] = submitRequest($riley, 'A resolved request');
    transition($inState['resolved'], $avery, ServiceRequestState::InProgress);
    transition($inState['resolved'], $avery, ServiceRequestState::Resolved, 'Fixed it.');

    $inState['closed'] = submitRequest($riley, 'A closed request');
    transition($inState['closed'], $avery, ServiceRequestState::InProgress);
    transition($inState['closed'], $avery, ServiceRequestState::Resolved, 'Fixed it.');
    transition($inState['closed'], $riley, ServiceRequestState::Closed);

    $page = html($this->actingAs($avery)->get('/requests?state='.$code)->assertOk());

    expect(RequestLists::rows($page))->toHaveCount(1)
        ->and(RequestLists::numbers($page))->toBe([$inState[$code]->number])
        ->and(RequestLists::rows($page)[0][2])->toBe($label)
        ->and(RequestLists::selected($page, '#state'))->toBe([$code])
        ->and(RequestLists::selected($page, '#assigned'))->toBe([''])
        ->and(RequestLists::summary($page))->toBe("Showing 1 to 1 of 1 request | State: {$label} | Assigned To: Anyone | Newest activity first")
        ->and($page->filter('title')->text())->toBe("Request Queue | {$label} | Campus IT Service Request Tracker")
        ->and(RequestLists::linkTargets($page, 'Clear Filters'))->toBe([route('requests.index')]);

    // Positive control: without the filter, all five are listed.
    expect(RequestLists::numbers(html($this->actingAs($avery)->get('/requests')->assertOk())))->toHaveCount(5);
})->with([
    'New' => ['new', 'New'],
    'In Progress' => ['in_progress', 'In Progress'],
    'On Hold' => ['on_hold', 'On Hold'],
    'Resolved' => ['resolved', 'Resolved'],
    'Closed' => ['closed', 'Closed'],
])->group('f3');

// T-143 | Must | M4 | R3.4
// The web ignores an invalid value rather than reporting it (only the API
// answers 400): the page loads, the select shows All States or Anyone, and
// the summary line reads back what was applied.
test('T-143 an invalid filter value is ignored with a 200', function (string $query) {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $this->travelTo('2026-12-01 14:00:00');
    $new = submitRequest($riley, 'A request that stays new');
    $this->travel(5)->minutes();
    $started = submitRequest($riley, 'A request in progress');
    transition($started, $avery, ServiceRequestState::InProgress);

    $page = html($this->actingAs($avery)->get('/requests?'.$query)->assertOk());

    expect(RequestLists::numbers($page))->toBe([$started->number, $new->number])
        ->and(RequestLists::selected($page, '#state'))->toBe([''])
        ->and(RequestLists::selected($page, '#assigned'))->toBe([''])
        ->and(RequestLists::summary($page))->toBe('Showing 1 to 2 of 2 requests | State: All States | Assigned To: Anyone | Newest activity first')
        ->and($page->filter('title')->text())->toBe('Request Queue | Campus IT Service Request Tracker')
        ->and($page->filter('.error-summary'))->toHaveCount(0)
        ->and(RequestLists::linkTargets($page, 'Clear Filters'))->toBe([]);
})->with([
    'an unknown state' => ['state=done'],
    'a state sent as an array' => ['state[]=new'],
    'a state label' => ['state=In%20Progress'],
    'an upper-case state code' => ['state=NEW'],
    'an empty state' => ['state='],
    'an unknown assignment filter' => ['assigned=everyone'],
    'an assignment filter sent as an array' => ['assigned[]=me'],
    'a page sent as an array' => ['page[]=2'],
    'a page that is not a number' => ['page=two'],
])->group('f3');

// T-143 | Must | M4 | R3.4
// Filters persist across pages: the pagination links, the selects, the summary
// line and the page title keep them, combined with Assigned To.
test('T-143 the applied filters are kept across pages', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
    $this->travelTo('2026-12-01 14:00:00');
    $mine = [];

    foreach (range(1, 16) as $count) {
        $serviceRequest = submitRequest($riley, "Avery's request number {$count}");
        $mine[] = transition($serviceRequest, $avery, ServiceRequestState::InProgress)->number;
        $this->travel(1)->minutes();
    }

    transition(submitRequest($riley, 'Alex has this one'), $alex, ServiceRequestState::InProgress);
    submitRequest($riley, 'Nobody has this one yet');
    $newestFirst = array_reverse($mine);
    $filtered = ['state' => 'in_progress', 'assigned' => 'me'];

    $first = html($this->actingAs($avery)->get(route('requests.index', $filtered))->assertOk());
    $next = (string) $first->filter('nav[aria-label="Pagination"] a[rel="next"]')->attr('href');

    expect(RequestLists::numbers($first))->toBe(array_slice($newestFirst, 0, 15))
        ->and(array_unique(array_column(RequestLists::rows($first), 2)))->toBe(['In Progress'])
        ->and(array_unique(array_column(RequestLists::rows($first), 5)))->toBe(['Avery Agent (you)'])
        ->and(RequestLists::summary($first))->toBe('Showing 1 to 15 of 16 requests | State: In Progress | Assigned To: Me | Newest activity first')
        ->and($first->filter('title')->text())->toBe('Request Queue | In Progress | Assigned to Me | Campus IT Service Request Tracker')
        ->and($next)->toBe(route('requests.index', [...$filtered, 'page' => 2]));

    $second = html($this->actingAs($avery)->get($next)->assertOk());

    expect(RequestLists::numbers($second))->toBe([$mine[0]])
        ->and(RequestLists::selected($second, '#state'))->toBe(['in_progress'])
        ->and(RequestLists::selected($second, '#assigned'))->toBe(['me'])
        ->and(RequestLists::summary($second))->toBe('Showing 16 to 16 of 16 requests | State: In Progress | Assigned To: Me | Newest activity first')
        ->and($second->filter('title')->text())->toBe('Request Queue | In Progress | Assigned to Me | Page 2 of 2 | Campus IT Service Request Tracker')
        ->and($second->filter('nav[aria-label="Pagination"] a[rel="prev"]')->attr('href'))->toBe(route('requests.index', [...$filtered, 'page' => 1]))
        ->and(RequestLists::linkTargets($second, 'Clear Filters'))->toBe([route('requests.index')]);

    // A page past the end keeps the filters in its link to the last page.
    $past = html($this->actingAs($avery)->get(route('requests.index', [...$filtered, 'page' => 5]))->assertOk());
    $empty = $past->filter('main .empty-state');

    expect($empty->filter('h2')->text())->toBe('No Requests on This Page')
        ->and($empty->filter('p')->first()->text())->toBe('This list ends on page 2.')
        ->and($empty->filter('a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]))->toBe([['Go to Page 2', route('requests.index', [...$filtered, 'page' => 2])]])
        ->and($past->filter('title')->text())->toBe('Request Queue | In Progress | Assigned to Me | Page 5 of 2 | Campus IT Service Request Tracker')
        ->and(RequestLists::selected($past, '#state'))->toBe(['in_progress'])
        ->and($past->filter('main table'))->toHaveCount(0);
})->group('f3');

// T-143 | Must | M4 | R3.4
// The pagination links and Go to Page carry the filters the queue applied, and
// nothing it ignored: an invalid value, per_page (the web keeps 15 a page) and
// any other parameter in the address are dropped, while every valid filter
// stays. They are written as Back to Request Queue writes the queue, so Next
// from page 1 is the address the back link returns to from page 2.
test('T-143 the pagination links carry only the applied filters', function (string $query, array $applied) {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $this->travelTo('2026-12-01 14:00:00');

    // Sixteen requests, all In Progress and Avery's, so every case lists the same two pages.
    $serviceRequests = [];

    foreach (range(1, 16) as $count) {
        $serviceRequests[] = transition(submitRequest($riley, "Avery's request number {$count}"), $avery, ServiceRequestState::InProgress);
        $this->travel(1)->minutes();
    }

    $links = fn (Crawler $page): array => $page->filter('nav[aria-label="Pagination"] a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]);
    $pageTwo = route('requests.index', [...$applied, 'page' => 2]);

    $first = html($this->actingAs($avery)->get('/requests?'.$query)->assertOk());

    expect(RequestLists::numbers($first))->toHaveCount(15)
        ->and($links($first))->toBe([['Next', $pageTwo]]);

    $second = html($this->actingAs($avery)->get('/requests?'.$query.'&page=2')->assertOk());

    expect(RequestLists::numbers($second))->toHaveCount(1)
        ->and($links($second))->toBe([['Previous', route('requests.index', [...$applied, 'page' => 1])]]);

    $detail = html($this->actingAs($avery)->get(route('requests.show', $serviceRequests[0]))->assertOk());

    expect(RequestLists::linkTargets($detail, 'Back to Request Queue'))->toBe([$pageTwo]);

    $past = html($this->actingAs($avery)->get('/requests?'.$query.'&page=5')->assertOk());

    expect($past->filter('main .empty-state a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]))->toBe([['Go to Page 2', $pageTwo]]);
})->with([
    'an invalid state beside a valid assignment filter' => ['state=done&assigned=me', ['assigned' => 'me']],
    'a state sent as an array' => ['state[]=new&assigned=me', ['assigned' => 'me']],
    'an invalid assignment filter beside a valid state' => ['state=in_progress&assigned=everyone', ['state' => 'in_progress']],
    'an unknown parameter' => ['requester_id=1&state=in_progress&sort=title', ['state' => 'in_progress']],
    'per_page, which the web does not read' => ['per_page=5&assigned=me&state=in_progress', ['state' => 'in_progress', 'assigned' => 'me']],
    'empty values' => ['state=&assigned=', []],
])->group('f3');

// T-143 | Must | M4 | R3.4
// The seeded filters as S5 describes them (Guided Tour step 4 runs the first).
test('T-143 the seeded queue filters as the wireframe shows, and filters that match nothing say so', function () {
    $this->travelTo('2026-12-06 21:30:00');
    $this->seed(DatabaseSeeder::class);
    $avery = User::query()->where('email', 'avery.agent@example.com')->sole();

    $unassignedNew = html($this->actingAs($avery)->get('/requests?state=new&assigned=unassigned')->assertOk());

    expect(RequestLists::numbers($unassignedNew))->toBe(['SR-0020', 'SR-0019'])
        ->and($unassignedNew->filter('title')->text())->toBe('Request Queue | New | Unassigned | Campus IT Service Request Tracker')
        ->and(RequestLists::summary($unassignedNew))->toBe('Showing 1 to 2 of 2 requests | State: New | Assigned To: Unassigned | Newest activity first');

    $mine = html($this->actingAs($avery)->get('/requests?assigned=me')->assertOk());

    expect(RequestLists::summary($mine))->toBe('Showing 1 to 9 of 9 requests | State: All States | Assigned To: Me | Newest activity first')
        ->and($mine->filter('title')->text())->toBe('Request Queue | Assigned to Me | Campus IT Service Request Tracker')
        ->and(RequestLists::rows($mine)[0])->toBe(['SR-0017', 'Sign-in code never arrives on my phone', 'New', 'High', 'Riley Requester', 'Avery Agent (you)', '3 Dec 2026, 8:30 a.m.', '3 Dec 2026, 9:00 a.m.'])
        ->and(array_unique(array_column(RequestLists::rows($mine), 5)))->toBe(['Avery Agent (you)']);

    // Filters that match nothing: the form keeps the applied values.
    $none = html($this->actingAs($avery)->get('/requests?state=closed&assigned=unassigned')->assertOk());
    $empty = $none->filter('main .empty-state');

    expect($empty->filter('h2')->text())->toBe('No Matching Requests')
        ->and($empty->filter('p')->first()->text())->toBe('No requests match these filters.')
        ->and($empty->filter('a')->each(fn (Crawler $link): array => [$link->text(), $link->attr('href')]))->toBe([['Clear Filters', route('requests.index')]])
        ->and(RequestLists::linkTargets($none, 'Clear Filters'))->toBe([route('requests.index'), route('requests.index')])
        ->and(RequestLists::selected($none, '#state'))->toBe(['closed'])
        ->and(RequestLists::selected($none, '#assigned'))->toBe(['unassigned'])
        ->and($none->filter('title')->text())->toBe('Request Queue | Closed | Unassigned | Campus IT Service Request Tracker')
        ->and($none->filter('main table, #requests-summary'))->toHaveCount(0)
        ->and($none->filter('main')->text())->not->toContain('No Requests Yet');

    expect(ServiceRequest::query()->count())->toBe(20);
})->group('f3');

// T-143 | Must | M4 | R3.4
// The applied filters are kept on the way back too (S6 annotation 1): Back to
// Request Queue returns to the queue as last shown, written the way Apply
// Filters and the pagination links write it (State, then Assigned To, then the
// page), whatever order the address had and without the values the queue
// ignored, so one view of the queue has one URL.
test('T-143 back to request queue returns to the filtered queue as last shown', function (string $query, string $back) {
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest(User::factory()->requester()->create());

    // Before any list is shown, the link goes to the queue itself.
    $before = html($this->actingAs($avery)->get(route('requests.show', $serviceRequest))->assertOk());

    expect(RequestLists::linkTargets($before, 'Back to Request Queue'))->toBe([route('requests.index')]);

    $this->actingAs($avery)->get('/requests?'.$query)->assertOk();

    $after = html($this->actingAs($avery)->get(route('requests.show', $serviceRequest))->assertOk());

    expect(RequestLists::linkTargets($after, 'Back to Request Queue'))->toBe([$back]);
})->with([
    'as apply filters sends it' => ['state=new&assigned=unassigned', 'http://localhost/requests?state=new&assigned=unassigned'],
    'in another order' => ['assigned=unassigned&state=new', 'http://localhost/requests?state=new&assigned=unassigned'],
    'with the page' => ['page=2&assigned=me&state=in_progress', 'http://localhost/requests?state=in_progress&assigned=me&page=2'],
    'with ignored values' => ['state=archived&assigned=everyone&sort=title&page=0', 'http://localhost/requests'],
    'one filter' => ['assigned=me&sort=title', 'http://localhost/requests?assigned=me'],
])->group('f3');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
test('T-151 the page shell is in place on the request queue', function (string $query, string $title) {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);

    foreach (range(1, 16) as $count) {
        transition(submitRequest($riley, "Avery's request number {$count}"), $avery, ServiceRequestState::InProgress);
    }

    PageShell::assert($this->actingAs($avery)->get('/requests'.$query), 200, $title, LayoutPages::AGENT);
})->with([
    'unfiltered' => ['', 'Request Queue'],
    'filtered, on page 2' => ['?state=in_progress&assigned=me&page=2', 'Request Queue | In Progress | Assigned to Me | Page 2 of 2'],
    'filters that match nothing' => ['?state=closed&assigned=unassigned', 'Request Queue | Closed | Unassigned'],
    'past the end' => ['?page=4', 'Request Queue | Page 4 of 2'],
])->group('f1', 'f3', 'f10');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
test('T-151 the page shell is in place on an empty request queue', function () {
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);

    PageShell::assert($this->actingAs($avery)->get('/requests'), 200, 'Request Queue', LayoutPages::AGENT);
})->group('f1', 'f3', 'f10');
