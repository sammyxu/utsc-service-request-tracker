<?php

declare(strict_types=1);

use Tests\Feature\Api\Transitions\Support\Cast;
use Tests\Feature\Api\Transitions\Support\Expected;
use Tests\Feature\Api\Transitions\Support\Responses;
use Tests\Support\LifecycleFixture;

/*
| The transition matrix over HTTP (T-020), with the other agent (T-021) and the
| other requester (T-024) as extra datasets on the same arrangement: Riley's
| request, assigned to Avery and brought to each state through the actions,
| along the test oracle's rows. Every expected outcome is read from the fixture
| (tests/Fixtures/lifecycle.php), never from application code.
|
| Every rejection must write nothing: the snapshot is taken after the clock moves
| on five minutes, so a stray write would change updated_at.
*/

/**
 * The fixture's rows whose actor is the owning requester.
 *
 * @return array<string, array{0: string, 1: string, 2: string, 3: bool}>
 */
function transitionMatrixRequesterRules(): array
{
    return array_filter(LifecycleFixture::allowedRules(), fn (array $row): bool => LifecycleFixture::actor($row[2])['role'] === 'requester');
}

/**
 * The fixture's agent rows that only the assigned agent may use once another
 * agent holds the request: assigned_agent and assigned_agent_or_any_if_unassigned.
 *
 * @return array<string, array{0: string, 1: string, 2: string, 3: bool}>
 */
function transitionMatrixAssignedAgentRules(): array
{
    return array_filter(LifecycleFixture::allowedRules(), fn (array $row): bool => in_array($row[2], ['assigned_agent', 'assigned_agent_or_any_if_unassigned'], true));
}

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

// T-020 | Must | M3 | R5.1, R5.2, R7.5
test('T-020 the assigned agent gets the fixture\'s answer for every ordered pair', function (string $from, string $to) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn($from);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $note = 'Checked through the transition matrix.';

    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $to, 'note' => $note]);

    if (Expected::hasRuleFor($from, $to, 'agent')) {
        // An agent rule: the assigned agent may use it, and stays assigned.
        Responses::stateChanged($response, $serviceRequest, $cast->avery, $from, $to, $note, $before['history_count']);

        expect($response->json('data.assigned_agent.id'))->toBe($cast->avery->id);
    } elseif (LifecycleFixture::rowsBetween($from, $to) !== []) {
        // The pair's rules belong only to the other role.
        Responses::rejected($response, 403, Expected::forbidden($serviceRequest, $from, $to), $serviceRequest, $before);
    } else {
        // The same state, any change out of a final state and every other pair.
        Responses::rejected($response, 409, Expected::invalidTransition($serviceRequest, $from, $to), $serviceRequest, $before);
    }
})->with('state pairs')->group('f5', 'f7');

// T-020 | Must | M3 | R5.1, R5.2, R7.5
test('T-020 the owning requester can use every requester rule', function (string $from, string $to, string $actor, bool $noteRequired) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn($from);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $note = 'Checked through the transition matrix.';

    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $to, 'note' => $note]);

    Responses::stateChanged($response, $serviceRequest, $cast->riley, $from, $to, $note, $before['history_count']);

    // Requester rules keep the assigned agent (Reopen Request included).
    expect($response->json('data.assigned_agent.id'))->toBe($cast->avery->id);
})->with(transitionMatrixRequesterRules())->group('f5', 'f7');

// T-021 | Must | M3 | R4.7, R5.7, RC.6
test('T-021 another agent is refused on each assigned-agent rule while Avery holds the request', function (string $from, string $to, string $actor, bool $noteRequired) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn($from);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $payload = ['to_state' => $to, 'note' => 'Alex tries to make this change.'];

    $response = apiAs($cast->alex)->postJson(Responses::transitionsUri($serviceRequest), $payload);

    Responses::rejected($response, 403, Expected::notAssignee($serviceRequest, $cast->avery), $serviceRequest, $before);

    // Positive control: the assigned agent makes the same change.
    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), $payload);

    Responses::stateChanged($response, $serviceRequest, $cast->avery, $from, $to, 'Alex tries to make this change.', $before['history_count']);
})->with(transitionMatrixAssignedAgentRules())->group('f4', 'f5');

// T-024 | Should | M3 | R3.2
test('T-024 another requester gets 404 for every transition call', function (string $from, string $to) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn($from);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $missingBody = withoutCorrelationId((array) apiAs($cast->robin)->postJson(Responses::transitionsUri(Responses::missingId()), ['to_state' => $to])->json());

    $response = apiAs($cast->robin)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $to, 'note' => 'Robin tries to change this.']);

    Responses::rejected($response, 404, Expected::requestNotFound(), $serviceRequest, $before);

    // The same body as for an id that does not exist.
    expect(withoutCorrelationId((array) $response->json()))->toBe($missingBody);

    // Positive control: the request exists, and its owner can see it.
    apiAs($cast->riley)->getJson(Responses::showUri($serviceRequest))->assertOk();
})->with('state pairs')->group('f3', 'f4', 'f5');

// T-024 | Should | M3 | R3.2
test('T-024 another requester gets 404 for every assignment call', function (string $state, string $call) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn($state);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $payload = $call === 'take over' ? ['take_over_from' => $cast->avery->id, 'note' => 'Robin tries to take this over.'] : [];
    $missingBody = withoutCorrelationId((array) apiAs($cast->robin)->putJson(Responses::assigneeUri(Responses::missingId()), $payload)->json());

    $response = apiAs($cast->robin)->putJson(Responses::assigneeUri($serviceRequest), $payload);

    Responses::rejected($response, 404, Expected::requestNotFound(), $serviceRequest, $before);

    expect(withoutCorrelationId((array) $response->json()))->toBe($missingBody);

    // Positive control: the request exists, and its owner can see it.
    apiAs($cast->riley)->getJson(Responses::showUri($serviceRequest))->assertOk();
})->with(LifecycleFixture::states())->with(['assign to me', 'take over'])->group('f3', 'f4', 'f5');
