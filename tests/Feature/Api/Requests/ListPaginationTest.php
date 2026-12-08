<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Api\Requests\Support\Arrange;

/*
| GET /api/v1/requests pages and order (04 API Design, Collection Envelope and
| Filters, Sorting and Pagination): 15 a page by default, at most 100; links keep
| the filters; most recent activity first, with the id as the tie-break.
*/

// T-091 | Should | M3 | R3.7
test('T-091 pages default to 15, and meta and links describe the page', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    for ($i = 0; $i < 20; $i++) {
        submitRequest($riley);
    }

    $first = apiAs($avery)->getJson('/api/v1/requests')->assertOk();

    expect($first->json('data'))->toHaveCount(15)
        ->and($first->json('meta'))->toBe([
            'current_page' => 1, 'per_page' => 15, 'from' => 1, 'to' => 15, 'total' => 20, 'last_page' => 2,
            'filters' => ['state' => null, 'assigned' => null],
        ])
        ->and($first->json('links'))->toBe([
            'first' => Arrange::LIST_URL.'?page=1', 'last' => Arrange::LIST_URL.'?page=2', 'prev' => null, 'next' => Arrange::LIST_URL.'?page=2',
        ]);

    $second = apiAs($avery)->getJson('/api/v1/requests?page=2')->assertOk();

    expect($second->json('data'))->toHaveCount(5)
        ->and($second->json('meta.from'))->toBe(16)
        ->and($second->json('meta.to'))->toBe(20)
        ->and($second->json('links.prev'))->toBe(Arrange::LIST_URL.'?page=1')
        ->and($second->json('links.next'))->toBeNull()
        ->and(array_intersect(Arrange::ids($first->json('data')), Arrange::ids($second->json('data'))))->toBe([]);
})->group('f3');

// T-091 | Should | M3 | R3.7
test('T-091 meta and links keep the filters', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    for ($i = 0; $i < 12; $i++) {
        submitRequest($riley);
    }

    Arrange::requestIn(ServiceRequestState::InProgress, $riley, $avery);

    $response = apiAs($avery)->getJson('/api/v1/requests?state=new&assigned=unassigned&per_page=5&page=2')->assertOk();
    $url = Arrange::LIST_URL.'?state=new&assigned=unassigned&per_page=5&page=';

    expect($response->json('data'))->toHaveCount(5)
        ->and(array_unique(array_column($response->json('data'), 'state')))->toBe(['new'])
        ->and($response->json('meta'))->toBe([
            'current_page' => 2, 'per_page' => 5, 'from' => 6, 'to' => 10, 'total' => 12, 'last_page' => 3,
            'filters' => ['state' => 'new', 'assigned' => 'unassigned'],
        ])
        ->and($response->json('links'))->toBe([
            'first' => "{$url}1", 'last' => "{$url}3", 'prev' => "{$url}1", 'next' => "{$url}3",
        ]);

    // Following next keeps the filters: the last page holds the remaining two New requests.
    $last = apiAs($avery)->getJson((string) $response->json('links.next'))->assertOk();

    expect($last->json('data'))->toHaveCount(2)
        ->and($last->json('meta.filters'))->toBe(['state' => 'new', 'assigned' => 'unassigned'])
        ->and($last->json('links.next'))->toBeNull();
})->group('f3');

// T-091 | Should | M3 | R3.7
// The links are built from the list as read, not copied from the address: every
// applied filter and per_page, in that order, then the page. An unknown parameter
// such as requester_id and an empty value are never carried into them. Requesters
// may filter inside their own scope, so a requester's state stays in their links.
test('T-091 links keep every applied filter and per_page and drop what the list ignored', function (string $viewer, string $query, string $kept, array $filters) {
    $riley = User::factory()->requester()->create();
    $robin = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    // Riley: seven New requests and one In Progress; Robin: one New request.
    for ($i = 0; $i < 7; $i++) {
        submitRequest($riley);
    }

    Arrange::requestIn(ServiceRequestState::InProgress, $riley, $avery);
    submitRequest($robin);

    $caller = ['requester' => $riley, 'agent' => $avery][$viewer];
    $response = apiAs($caller)->getJson("/api/v1/requests?{$query}&page=2")->assertOk();
    $url = Arrange::LIST_URL.'?'.$kept.'page=';

    expect($response->json('data'))->toHaveCount(3)
        ->and($response->json('meta.last_page'))->toBe(3)
        ->and($response->json('meta.filters'))->toBe($filters)
        ->and($response->json('links'))->toBe([
            'first' => "{$url}1", 'last' => "{$url}3", 'prev' => "{$url}1", 'next' => "{$url}3",
        ]);

    // Following next gives the same list's last page, with the same links.
    $last = apiAs($caller)->getJson((string) $response->json('links.next'))->assertOk();

    expect($last->json('meta.current_page'))->toBe(3)
        ->and($last->json('meta.filters'))->toBe($filters)
        ->and($last->json('links.prev'))->toBe("{$url}2");
})->with([
    "a requester's state, with parameters the list does not read" => ['requester', 'requester_id=1&state=new&sort=title&per_page=3', 'state=new&per_page=3&', ['state' => 'new', 'assigned' => null]],
    "an agent's filters in another order" => ['agent', 'per_page=3&assigned=unassigned&assigned_agent_id=1&state=new', 'state=new&assigned=unassigned&per_page=3&', ['state' => 'new', 'assigned' => 'unassigned']],
    'empty values, which count as absent' => ['agent', 'state=&assigned=&per_page=3', 'per_page=3&', ['state' => null, 'assigned' => null]],
])->group('f3');

// T-091 | Should | M3 | R3.7
test('T-091 per_page accepts 1 to 100 and refuses anything else with 400', function (string $perPage, ?int $expectedCount) {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    for ($i = 0; $i < 3; $i++) {
        submitRequest($riley);
    }

    $response = apiAs($avery)->getJson("/api/v1/requests?per_page={$perPage}");

    if ($expectedCount === null) {
        expect($response)->toBeApiError(400, 'invalid_query_parameter', '1 query parameter is invalid: per_page.')
            ->and($response->json('errors'))->toBe(['per_page' => ['Per page must be a whole number from 1 to 100.']]);

        return;
    }

    $response->assertOk();
    expect($response->json('data'))->toHaveCount($expectedCount)
        ->and($response->json('meta.per_page'))->toBe((int) $perPage);
})->with([
    '1' => ['1', 1],
    '100' => ['100', 3],
    '101' => ['101', null],
    '0' => ['0', null],
    '-5' => ['-5', null],
    '2.5' => ['2.5', null],
    'ten' => ['ten', null],
])->group('f3');

// T-091 | Should | M3 | R3.7
test('T-091 a page past the end is 200 with empty data and correct meta', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    for ($i = 0; $i < 20; $i++) {
        submitRequest($riley);
    }

    $response = apiAs($avery)->getJson('/api/v1/requests?page=3')->assertOk();

    expect($response->json('data'))->toBe([])
        ->and($response->json('meta'))->toBe([
            'current_page' => 3, 'per_page' => 15, 'from' => null, 'to' => null, 'total' => 20, 'last_page' => 2,
            'filters' => ['state' => null, 'assigned' => null],
        ])
        ->and($response->json('links.last'))->toBe(Arrange::LIST_URL.'?page=2');

    // A page that is not a whole number of 1 or more is a 400.
    foreach (['0', 'two', '-1'] as $page) {
        $invalid = apiAs($avery)->getJson("/api/v1/requests?page={$page}");

        expect($invalid)->toBeApiError(400, 'invalid_query_parameter', '1 query parameter is invalid: page.')
            ->and($invalid->json('errors'))->toBe(['page' => ['Page must be a whole number of 1 or more.']]);
    }
})->group('f3');

// T-091 | Should | M3 | R3.7
// A page too far out for its offset to fit a 64-bit integer, or too large to be
// one at all, is read as the highest page any list can address, 92233720368547758.
// It is past the end like any other, never page 1 again, and meta stays whole numbers.
test('T-091 a page number too large to reach is still a page past the end', function (string $page, int $perPage) {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    for ($i = 0; $i < 3; $i++) {
        submitRequest($riley);
    }

    $response = apiAs($avery)->getJson("/api/v1/requests?per_page={$perPage}&page={$page}")->assertOk();

    expect($response->json('data'))->toBe([])
        ->and($response->json('meta'))->toBe([
            'current_page' => 92233720368547758, 'per_page' => $perPage, 'from' => null, 'to' => null, 'total' => 3, 'last_page' => 1,
            'filters' => ['state' => null, 'assigned' => null],
        ])
        ->and($response->json('links.next'))->toBeNull()
        ->and($response->json('links.last'))->toBe(Arrange::LIST_URL."?per_page={$perPage}&page=1");

    // Positive control: page 1 of the same list holds all three requests.
    expect(apiAs($avery)->getJson("/api/v1/requests?per_page={$perPage}&page=1")->assertOk()->json('data'))->toHaveCount(3);
})->with([
    'the highest page, 100 a page' => ['92233720368547758', 100],
    'one past it, 100 a page' => ['92233720368547759', 100],
    'the largest 64-bit integer' => ['9223372036854775807', 15],
    'the largest 64-bit integer, 100 a page' => ['9223372036854775807', 100],
    'one past the largest 64-bit integer' => ['9223372036854775808', 15],
    'a 30-digit page' => ['999999999999999999999999999999', 100],
])->group('f3');

// T-092 | Should | M3 | R3.7
test('T-092 the list is sorted by updated_at descending with an id tie-break, stable when timestamps are equal', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    // A at 14:00, B at 14:05, C at 14:10; Avery assigns A at 14:15; D, E and F all at 14:20.
    $requestA = submitRequest($riley);
    $this->travel(5)->minutes();
    $b = submitRequest($riley)->id;
    $this->travel(5)->minutes();
    $c = submitRequest($riley)->id;
    $this->travel(5)->minutes();
    $a = assignToMe($requestA, $avery)->id;
    $this->travel(5)->minutes();
    [$d, $e, $f] = [submitRequest($riley)->id, submitRequest($riley)->id, submitRequest($riley)->id];

    $expected = [$f, $e, $d, $a, $c, $b];

    $response = apiAs($avery)->getJson('/api/v1/requests')->assertOk();

    expect(Arrange::ids($response->json('data')))->toBe($expected)
        ->and(array_column($response->json('data'), 'updated_at'))->toBe([
            '2026-12-01T14:20:00Z', '2026-12-01T14:20:00Z', '2026-12-01T14:20:00Z',
            '2026-12-01T14:15:00Z', '2026-12-01T14:10:00Z', '2026-12-01T14:05:00Z',
        ]);

    // Pages of two split the three equal timestamps across a page boundary, yet
    // together they repeat and skip nothing, and asking again gives the same order.
    $paged = [];

    foreach ([1, 2, 3] as $page) {
        $paged = [...$paged, ...Arrange::ids(apiAs($avery)->getJson("/api/v1/requests?per_page=2&page={$page}")->assertOk()->json('data'))];
    }

    expect($paged)->toBe($expected)
        ->and(Arrange::ids(apiAs($avery)->getJson('/api/v1/requests')->json('data')))->toBe($expected)
        ->and(Arrange::ids(apiAs($riley)->getJson('/api/v1/requests')->json('data')))->toBe($expected);
})->group('f3');

// T-093 | Could | M3 | R3.7
test('T-093 the number of queries for a list page does not grow with the number of rows', function (string $viewer) {
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();
    $riley = User::factory()->requester()->create();
    $caller = ['agent' => $avery, 'requester' => $riley][$viewer];

    $queriesForList = function () use ($caller): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        apiAs($caller)->getJson('/api/v1/requests?per_page=100')->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    // Two requests: one unassigned, one Avery is working on.
    submitRequest($riley);
    Arrange::requestIn(ServiceRequestState::InProgress, $riley, $avery);
    $few = $queriesForList();

    // Twenty more, from other requesters as well, held by both agents, in every state.
    foreach (range(1, 4) as $i) {
        $requester = $i % 2 === 0 ? $riley : User::factory()->requester()->create();

        foreach (ServiceRequestState::cases() as $state) {
            Arrange::requestIn($state, $requester, $i <= 2 ? $avery : $alex);
        }
    }

    $many = $queriesForList();

    // The log saw the list's queries (the count, the page and its people), and no more for more rows.
    expect($few)->toBeGreaterThan(0)
        ->and($many)->toBe($few);
})->with(['agent', 'requester'])->group('f3');
