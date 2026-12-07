<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Tests\Feature\Api\Requests\Support\Arrange;

/*
| GET /api/v1/requests: who sees what, and what each item carries (04 API Design,
| Collection Envelope and Filters, Sorting and Pagination; F03 View Requests).
| Requesters see only their own requests; agents see every request.
*/

// T-085 | Must | M3 | R3.1, R7.2
test("T-085 a requester's list holds only their own requests, and the totals count only theirs", function () {
    $riley = User::factory()->requester()->create();
    $robin = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    $rileys = [
        submitRequest($riley)->id,
        Arrange::requestIn(ServiceRequestState::InProgress, $riley, $avery)->id,
        Arrange::requestIn(ServiceRequestState::Closed, $riley, $avery)->id,
    ];
    $robins = [
        submitRequest($robin)->id,
        Arrange::requestIn(ServiceRequestState::Resolved, $robin, $avery)->id,
    ];

    $response = apiAs($riley)->getJson('/api/v1/requests')->assertOk();

    expect(Arrange::ids($response->json('data')))->toEqualCanonicalizing($rileys)
        ->and(array_unique(array_column($response->json('data'), 'requester'), SORT_REGULAR))->toBe([Arrange::person($riley, false)])
        ->and($response->json('meta.total'))->toBe(3)
        ->and($response->json('meta.to'))->toBe(3)
        ->and($response->json('meta.last_page'))->toBe(1);

    $response = apiAs($robin)->getJson('/api/v1/requests')->assertOk();

    expect(Arrange::ids($response->json('data')))->toEqualCanonicalizing($robins)
        ->and($response->json('meta.total'))->toBe(2);

    // Positive control: the same rows exist for an agent.
    expect(apiAs($avery)->getJson('/api/v1/requests')->assertOk()->json('meta.total'))->toBe(5);
})->group('f3', 'f7');

// T-086 | Must | M3 | R3.3
test("T-086 an agent's list holds every request", function () {
    $riley = User::factory()->requester()->create();
    $robin = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();

    $all = [
        submitRequest($riley)->id,
        Arrange::requestIn(ServiceRequestState::InProgress, $riley, $avery)->id,
        Arrange::requestIn(ServiceRequestState::OnHold, $robin, $alex)->id,
        Arrange::requestIn(ServiceRequestState::Resolved, $robin, $alex)->id,
        Arrange::requestIn(ServiceRequestState::Closed, $riley, $alex)->id,
        submitRequest($robin)->id,
    ];

    // Whoever holds the request: Avery holds one, Alex three, and two are unassigned.
    foreach ([$avery, $alex] as $agent) {
        $response = apiAs($agent)->getJson('/api/v1/requests')->assertOk();

        expect(Arrange::ids($response->json('data')))->toEqualCanonicalizing($all)
            ->and($response->json('meta.total'))->toBe(6);
    }
})->group('f3');

// T-089 | Must | M3 | R3.1
test('T-089 requesters cannot widen their list with requester_id or assigned_agent_id, and their state filter stays scoped', function (string $query, array $expected) {
    $riley = User::factory()->requester()->create();
    $robin = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    $ids = [
        'riley new' => submitRequest($riley)->id,
        'riley in progress' => Arrange::requestIn(ServiceRequestState::InProgress, $riley, $avery)->id,
        'robin new' => submitRequest($robin)->id,
        'robin in progress' => Arrange::requestIn(ServiceRequestState::InProgress, $robin, $avery)->id,
    ];
    $query = strtr($query, ['{robin}' => (string) $robin->id, '{avery}' => (string) $avery->id]);

    $response = apiAs($riley)->getJson("/api/v1/requests?{$query}")->assertOk();

    expect(Arrange::ids($response->json('data')))->toEqualCanonicalizing(array_values(array_intersect_key($ids, array_flip($expected))))
        ->and($response->json('meta.total'))->toBe(count($expected));

    // Positive control: an agent's list holds Robin's requests too.
    expect(apiAs($avery)->getJson('/api/v1/requests')->assertOk()->json('meta.total'))->toBe(4);
})->with([
    'requester_id of another requester' => ['requester_id={robin}', ['riley new', 'riley in progress']],
    'assigned_agent_id of the agent' => ['assigned_agent_id={avery}', ['riley new', 'riley in progress']],
    'both, as arrays' => ['requester_id[]={robin}&assigned_agent_id[]={avery}', ['riley new', 'riley in progress']],
    'state new' => ['state=new', ['riley new']],
    'state in_progress' => ['state=in_progress', ['riley in progress']],
    'state new with requester_id' => ['state=new&requester_id={robin}', ['riley new']],
    'assigned unassigned' => ['assigned=unassigned', ['riley new']],
    // Requesters are never assigned, so "me" is always empty for them.
    'assigned me' => ['assigned=me', []],
])->group('f3');

// T-090 | Must | M3 | R3.5
test('T-090 list items carry the number, title, state, priority, requester, assigned agent and dates', function (string $viewer) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    // Submitted at 14:00, started by Avery at 14:05 (which assigns it), resolved at 14:10.
    $serviceRequest = submitRequest($riley, 'Laptop will not connect to the Wi-Fi');
    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.');

    $caller = ['requester' => $riley, 'agent' => $avery][$viewer];
    $agentCaller = $viewer === 'agent';
    $url = "http://localhost/api/v1/requests/{$serviceRequest->id}";

    $items = apiAs($caller)->getJson('/api/v1/requests')->assertOk()->json('data');

    expect($items)->toHaveCount(1)
        ->and(Arrange::canonical($items[0]))->toBe(Arrange::canonical([
            'id' => $serviceRequest->id,
            'number' => sprintf('SR-%04d', $serviceRequest->id),
            'title' => 'Laptop will not connect to the Wi-Fi',
            'description' => 'Since this morning my laptop says it cannot connect to the campus Wi-Fi.',
            'category' => 'network',
            'category_label' => 'Network',
            'priority' => 'high',
            'priority_label' => 'High',
            'state' => 'resolved',
            'state_label' => 'Resolved',
            'requester' => Arrange::person($riley, $agentCaller),
            'assigned_agent' => Arrange::person($avery, $agentCaller),
            'created_at' => '2026-12-01T14:00:00Z',
            'updated_at' => '2026-12-01T14:10:00Z',
            'assigned_at' => '2026-12-01T14:05:00Z',
            'resolved_at' => '2026-12-01T14:10:00Z',
            'closed_at' => null,
            // Avery may close it, and Riley may confirm or reopen it; list items carry
            // the actions too, but never the history.
            'actions' => [
                'assign_to_me' => false,
                'take_over' => false,
                'transitions' => $agentCaller
                    ? [
                        ['to_state' => 'closed', 'to_state_label' => 'Closed', 'action' => 'close', 'label' => 'Close Request', 'note_required' => false],
                    ]
                    : [
                        ['to_state' => 'closed', 'to_state_label' => 'Closed', 'action' => 'close', 'label' => 'Confirm Resolution', 'note_required' => false],
                        ['to_state' => 'in_progress', 'to_state_label' => 'In Progress', 'action' => 'reopen', 'label' => 'Reopen Request', 'note_required' => true],
                    ],
            ],
            'links' => ['self' => $url, 'history' => "{$url}/history"],
        ]));
})->with(['requester', 'agent'])->group('f3');

// T-094 | Should | M3 | R3.8
test('T-094 an empty list is 200 with data: []', function (string $case) {
    $riley = User::factory()->requester()->create();
    $robin = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    [$caller, $query, $filters] = match ($case) {
        'nothing submitted yet, as a requester' => [$riley, '', ['state' => null, 'assigned' => null]],
        'nothing submitted yet, as an agent' => [$avery, '', ['state' => null, 'assigned' => null]],
        'only other requesters have requests' => [$riley, '', ['state' => null, 'assigned' => null]],
        'no request matches the filter' => [$avery, '?state=closed', ['state' => 'closed', 'assigned' => null]],
    };

    if (in_array($case, ['only other requesters have requests', 'no request matches the filter'], true)) {
        submitRequest($robin);
        Arrange::requestIn(ServiceRequestState::InProgress, $robin, $avery);
    }

    $base = 'http://localhost/api/v1/requests?'.($query === '' ? '' : 'state=closed&');
    $response = apiAs($caller)->getJson("/api/v1/requests{$query}");

    $response->assertOk();
    expect(Arrange::canonical($response->json()))->toBe(Arrange::canonical([
        'data' => [],
        'links' => ['first' => "{$base}page=1", 'last' => "{$base}page=1", 'prev' => null, 'next' => null],
        'meta' => [
            'current_page' => 1,
            'per_page' => 15,
            'from' => null,
            'to' => null,
            'total' => 0,
            'last_page' => 1,
            'filters' => $filters,
        ],
    ]));
})->with([
    'nothing submitted yet, as a requester',
    'nothing submitted yet, as an agent',
    'only other requesters have requests',
    'no request matches the filter',
])->group('f3');
