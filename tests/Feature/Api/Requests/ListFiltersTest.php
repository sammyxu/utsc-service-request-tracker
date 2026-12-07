<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Tests\Feature\Api\Requests\Support\Arrange;

/*
| GET /api/v1/requests filters: state and assigned (04 API Design, Filters,
| Sorting and Pagination and List Query). An invalid value is a 400
| invalid_query_parameter in the API, never a 500.
*/

// T-087 | Must | M3 | R3.4
test('T-087 agents filter the list by each of the five states', function (string $state) {
    $riley = User::factory()->requester()->create();
    $robin = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();

    // Two requests in every state, from different requesters and agents.
    $byState = [];

    foreach (ServiceRequestState::cases() as $each) {
        $byState[$each->value] = [
            Arrange::requestIn($each, $riley, $avery)->id,
            Arrange::requestIn($each, $robin, $alex)->id,
        ];
    }

    $response = apiAs($avery)->getJson("/api/v1/requests?state={$state}")->assertOk();

    expect(Arrange::ids($response->json('data')))->toEqualCanonicalizing($byState[$state])
        ->and(array_unique(array_column($response->json('data'), 'state')))->toBe([$state])
        ->and($response->json('meta.total'))->toBe(2)
        ->and($response->json('meta.filters'))->toBe(['state' => $state, 'assigned' => null]);

    // Positive control: without the filter the agent sees all ten.
    expect(apiAs($avery)->getJson('/api/v1/requests')->assertOk()->json('meta.total'))->toBe(10);
})->with(['new', 'in_progress', 'on_hold', 'resolved', 'closed'])->group('f3');

// T-087 | Must | M3 | R3.4
test('T-087 an empty state filter counts as absent', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    submitRequest($riley);
    Arrange::requestIn(ServiceRequestState::Closed, $riley, $avery);

    $response = apiAs($avery)->getJson('/api/v1/requests?state=')->assertOk();

    expect($response->json('meta.total'))->toBe(2)
        ->and($response->json('meta.filters'))->toBe(['state' => null, 'assigned' => null]);
})->group('f3');

// T-088 | Must | M3 | R3.4, R7.7
test('T-088 an invalid state filter gets 400 invalid_query_parameter listing the five states, never 500', function (string $query) {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    submitRequest($riley);

    foreach ([$avery, $riley] as $caller) {
        $response = apiAs($caller)->getJson("/api/v1/requests?{$query}");

        expect($response)->toBeApiError(400, 'invalid_query_parameter', '1 query parameter is invalid: state.')
            ->and($response->json('errors'))->toBe(['state' => ['Choose a valid state: new | in_progress | on_hold | resolved | closed.']]);
    }

    // Positive control: a state code is accepted.
    apiAs($avery)->getJson('/api/v1/requests?state=new')->assertOk()->assertJsonPath('meta.total', 1);
})->with([
    'done' => ['state=done'],
    'cancelled' => ['state=cancelled'],
    'NEW' => ['state=NEW'],
    'In Progress' => ['state=In%20Progress'],
    'state[]=new' => ['state[]=new'],
    'state[0]=new&state[1]=closed' => ['state[0]=new&state[1]=closed'],
])->group('f3', 'f7');

// T-096 | Should | M3 | R3.10
test('T-096 the assigned filter narrows the list to me or to unassigned requests', function (string $who, string $query, array $expected, array $filters) {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();

    $ids = [
        'unassigned' => submitRequest($riley)->id,
        'held by avery' => assignToMe(submitRequest($riley), $avery)->id,
        'avery in progress' => Arrange::requestIn(ServiceRequestState::InProgress, $riley, $avery)->id,
        'alex in progress' => Arrange::requestIn(ServiceRequestState::InProgress, $riley, $alex)->id,
    ];
    $caller = ['avery' => $avery, 'alex' => $alex][$who];

    $response = apiAs($caller)->getJson("/api/v1/requests?{$query}")->assertOk();

    expect(Arrange::ids($response->json('data')))->toEqualCanonicalizing(array_values(array_intersect_key($ids, array_flip($expected))))
        ->and($response->json('meta.total'))->toBe(count($expected))
        ->and($response->json('meta.filters'))->toBe($filters);
})->with([
    'me, as Avery' => ['avery', 'assigned=me', ['held by avery', 'avery in progress'], ['state' => null, 'assigned' => 'me']],
    'me, as Alex' => ['alex', 'assigned=me', ['alex in progress'], ['state' => null, 'assigned' => 'me']],
    'unassigned' => ['avery', 'assigned=unassigned', ['unassigned'], ['state' => null, 'assigned' => 'unassigned']],
    'me and in_progress' => ['avery', 'assigned=me&state=in_progress', ['avery in progress'], ['state' => 'in_progress', 'assigned' => 'me']],
    'unassigned and in_progress' => ['avery', 'assigned=unassigned&state=in_progress', [], ['state' => 'in_progress', 'assigned' => 'unassigned']],
    'empty, so anyone' => ['avery', 'assigned=', ['unassigned', 'held by avery', 'avery in progress', 'alex in progress'], ['state' => null, 'assigned' => null]],
])->group('f3');

// T-096 | Should | M3 | R3.10
test('T-096 an invalid assigned filter gets 400 invalid_query_parameter listing me and unassigned', function (string $query) {
    $avery = User::factory()->agent()->create();

    $response = apiAs($avery)->getJson("/api/v1/requests?{$query}");

    expect($response)->toBeApiError(400, 'invalid_query_parameter', '1 query parameter is invalid: assigned.')
        ->and($response->json('errors'))->toBe(['assigned' => ['Choose a valid assignment filter: me | unassigned.']]);
})->with([
    'someone' => ['assigned=someone'],
    'ME' => ['assigned=ME'],
    'an agent id' => ['assigned=3'],
    'assigned[]=me' => ['assigned[]=me'],
])->group('f3');
