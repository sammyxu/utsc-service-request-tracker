<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use Tests\Feature\Api\Transitions\Support\Cast;
use Tests\Feature\Api\Transitions\Support\Expected;
use Tests\Feature\Api\Transitions\Support\Responses;

/*
| Rejected state changes: a to_state that is not a state code (422), the
| same-state copy (409), a stale expected_state (409) and a double submit (409).
| Each rejection writes nothing. Riley owns every request; Avery is its assigned
| agent.
*/

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

// T-028 | Must | M3 | R5.4
test('T-028 a to_state that is not a state code is refused with 422, never 500', function (mixed $toState, string $message) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('new');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $toState, 'note' => 'Starting on this now.']);

    Responses::rejected($response, 422, Expected::invalidField('to_state', $message), $serviceRequest, $before);

    // Positive control: a state code is accepted.
    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'in_progress', 'note' => 'Starting on this now.']);

    Responses::stateChanged($response, $serviceRequest, $cast->avery, 'new', 'in_progress', 'Starting on this now.', $before['history_count']);
})->with([
    'done' => ['done', 'Choose a valid state: new | in_progress | on_hold | resolved | closed.'],
    'cancelled' => ['cancelled', 'Choose a valid state: new | in_progress | on_hold | resolved | closed.'],
    'IN_PROGRESS' => ['IN_PROGRESS', 'Choose a valid state: new | in_progress | on_hold | resolved | closed.'],
    'In Progress' => ['In Progress', 'Choose a valid state: new | in_progress | on_hold | resolved | closed.'],
    // An empty string becomes null, so it is a missing state (04 API Design, Change State).
    'empty' => ['', 'Choose the state to move this request to.'],
    '42' => [42, 'Choose a valid state: new | in_progress | on_hold | resolved | closed.'],
    'an array' => [['in_progress'], 'Choose a valid state: new | in_progress | on_hold | resolved | closed.'],
])->group('f5');

// T-029 | Should | M3 | R5.3
test('T-029 asking for the state a request is already in gets the same-state copy', function (string $state, string $message) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn($state);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $state, 'note' => 'Trying the same state.']);

    Responses::rejected($response, 409, [
        'message' => sprintf($message, $serviceRequest->number),
        'code' => 'invalid_transition',
        'current_state' => $state,
        'requested_state' => $state,
        'allowed_next_states' => Expected::allowedNextStates($state),
    ], $serviceRequest, $before);
})->with([
    'In Progress' => ['in_progress', '%s is already In Progress.'],
    // The same-state check comes before the final-state check.
    'Closed' => ['closed', '%s is already Closed.'],
])->group('f5');

// T-031 | Should | M3 | R5.6
test('T-031 a stale expected_state is refused with the current state, and a matching one succeeds', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('in_progress');

    // Avery last saw the request In Progress; then, in another tab, put it on hold.
    $this->travel(5)->minutes();
    transition($serviceRequest, $cast->avery, ServiceRequestState::OnHold, 'Waiting for a replacement network card.');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), [
        'to_state' => 'resolved',
        'note' => 'Replaced the network card.',
        'expected_state' => 'in_progress',
    ]);

    Responses::rejected($response, 409, Expected::staleState($serviceRequest, 'in_progress', 'on_hold'), $serviceRequest, $before);

    // Positive control: an expected_state that matches the current state succeeds.
    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), [
        'to_state' => 'in_progress',
        'note' => 'The card arrived.',
        'expected_state' => 'on_hold',
    ]);

    Responses::stateChanged($response, $serviceRequest, $cast->avery, 'on_hold', 'in_progress', 'The card arrived.', $before['history_count']);
})->group('f5');

// T-032 | Should | M3 | R5.6, R6.1
test('T-032 a second identical call is refused with 409 and writes nothing', function (array $guard) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('in_progress');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $payload = ['to_state' => 'resolved', 'note' => 'Replaced the network card.', ...$guard];

    $first = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), $payload);

    Responses::stateChanged($first, $serviceRequest, $cast->avery, 'in_progress', 'resolved', 'Replaced the network card.', $before['history_count']);

    $this->travel(5)->minutes();
    $afterFirst = snapshot($serviceRequest);

    $second = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), $payload);

    // With expected_state (the web form always sends it), the second call is stale;
    // without it, the second call asks for the state the request is already in.
    $expected = $guard === []
        ? Expected::invalidTransition($serviceRequest, 'resolved', 'resolved')
        : Expected::staleState($serviceRequest, 'in_progress', 'resolved');

    Responses::rejected($second, 409, $expected, $serviceRequest, $afterFirst);
})->with([
    'with expected_state' => [['expected_state' => 'in_progress']],
    'without expected_state' => [[]],
])->group('f5', 'f6');
