<?php

declare(strict_types=1);

use Tests\Feature\Api\Transitions\Support\Cast;
use Tests\Feature\Api\Transitions\Support\Expected;
use Tests\Feature\Api\Transitions\Support\Responses;

/*
| Combined errors (04 API Design, Precedence): each call below breaks two or
| more rules at once, and the first failure in the documented order wins.
|
| All endpoints: 400 malformed_json, 401, 429, 404, 403 (policy), 422 (fields),
| then the domain checks. Transitions: stale_state, invalid_transition, forbidden,
| not_assignee, then the required note. Assignment: forbidden, 422,
| request_in_final_state, the no-op, then already_assigned.
|
| Riley owns every request; Avery is its assigned agent; Alex is another agent;
| Robin is another requester. Nothing is ever written.
*/

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 a malformed body comes before a missing token', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('in_progress');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = $this->call('POST', Responses::transitionsUri($serviceRequest), server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], content: '{"to_state": "resolved", "note": ');

    Responses::rejected($response, 400, ['message' => 'The request body is not valid JSON.', 'code' => 'malformed_json'], $serviceRequest, $before);
})->group('f5', 'f7');

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 a missing token comes before a request nobody can see and invalid fields', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('in_progress');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    foreach ([Responses::missingId(), $serviceRequest->id] as $id) {
        $response = $this->postJson(Responses::transitionsUri($id), ['to_state' => 'done']);

        Responses::rejected($response, 401, Expected::unauthenticated(), $serviceRequest, $before);

        expect($response->headers->get('WWW-Authenticate'))->toBe('Bearer');
    }
})->group('f5', 'f7');

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 the rate limit comes before a request the caller cannot see', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('in_progress');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Robin uses up the api limiter's 60 calls a minute.
    for ($call = 1; $call <= 60; $call++) {
        apiAs($cast->robin)->getJson('/api/v1/me')->assertOk();
    }

    $response = apiAs($cast->robin)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'resolved', 'note' => 'Robin tries to change this.']);

    Responses::rejected($response, 429, [
        'message' => 'Too many requests. Try again in 60 seconds.',
        'code' => 'rate_limited',
        'retry_after' => 60,
    ], $serviceRequest, $before);

    expect($response->headers->get('Retry-After'))->toBe('60');
})->group('f5', 'f7');

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 a request the caller cannot see comes before the policy and invalid fields', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('in_progress');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->robin)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'done', 'note' => str_repeat('a', 2001)]);

    Responses::rejected($response, 404, Expected::requestNotFound(), $serviceRequest, $before);

    // Robin is a requester, so the policy would refuse the assignment too, and take_over_from is not an id.
    $response = apiAs($cast->robin)->putJson(Responses::assigneeUri($serviceRequest), ['take_over_from' => 'Avery']);

    Responses::rejected($response, 404, Expected::requestNotFound(), $serviceRequest, $before);
})->group('f5', 'f7');

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 the policy comes before invalid fields and the final state', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('closed');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->riley)->putJson(Responses::assigneeUri($serviceRequest), ['take_over_from' => 'Avery', 'note' => str_repeat('a', 2001)]);

    Responses::rejected($response, 403, Expected::onlyAgentsAssign(), $serviceRequest, $before);
})->group('f5', 'f7');

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 invalid fields come before every domain check', function () {
    $cast = Cast::create();
    $closed = $cast->requestIn('closed');
    $new = $cast->requestIn('new');
    $this->travel(5)->minutes();
    $closedBefore = snapshot($closed);
    $newBefore = snapshot($new);

    // A disallowed pair with an over-long note: the 422, not the 409.
    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($new), ['to_state' => 'closed', 'note' => str_repeat('a', 2001)]);

    Responses::rejected($response, 422, Expected::invalidField('note', 'Note must be 2,000 characters or fewer.'), $new, $newBefore);

    // A stale and invalid expected_state from another agent: the 422, not the 409 or the 403.
    $response = apiAs($cast->alex)->postJson(Responses::transitionsUri($new), ['to_state' => 'in_progress', 'expected_state' => 'done']);

    Responses::rejected($response, 422, Expected::invalidField('expected_state', 'Choose a valid expected state: new | in_progress | on_hold | resolved | closed.'), $new, $newBefore);

    // An assignment with take_over_from that is not an id: the 422, not the 409 for the
    // Closed request or the stale take-over for the New one Avery holds. A JSON true is
    // not an id either, never read as the user with id 1.
    foreach (['Avery', true] as $takeOverFrom) {
        $response = apiAs($cast->alex)->putJson(Responses::assigneeUri($closed), ['take_over_from' => $takeOverFrom]);

        Responses::rejected($response, 422, Expected::invalidField('take_over_from', 'Enter the ID of the agent you are taking over from.'), $closed, $closedBefore);

        $response = apiAs($cast->alex)->putJson(Responses::assigneeUri($new), ['take_over_from' => $takeOverFrom]);

        Responses::rejected($response, 422, Expected::invalidField('take_over_from', 'Enter the ID of the agent you are taking over from.'), $new, $newBefore);
    }
})->group('f5', 'f7');

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 a stale expected_state comes before the lifecycle, the role and the assignment', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('in_progress');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Alex is not the assigned agent, In Progress to New is no rule, and the request is not On Hold.
    $response = apiAs($cast->alex)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'new', 'expected_state' => 'on_hold']);

    Responses::rejected($response, 409, Expected::staleState($serviceRequest, 'on_hold', 'in_progress'), $serviceRequest, $before);

    // The owner asks an agent-only pair with a stale expected_state and no required note.
    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'resolved', 'expected_state' => 'new']);

    Responses::rejected($response, 409, Expected::staleState($serviceRequest, 'new', 'in_progress'), $serviceRequest, $before);
})->group('f5', 'f7');

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 the lifecycle comes before the role', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('closed');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // A requester asking Closed to In Progress gets the final-state 409, not a 403.
    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'in_progress', 'note' => 'It broke again.']);

    Responses::rejected($response, 409, [
        'message' => "{$serviceRequest->number} is Closed, a final state, so its state cannot change.",
        'code' => 'invalid_transition',
        'current_state' => 'closed',
        'requested_state' => 'in_progress',
        'allowed_next_states' => [],
    ], $serviceRequest, $before);
})->group('f5', 'f7');

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 the role comes before the assignment', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('resolved');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Alex is not the assigned agent, but Resolved to In Progress is a requester rule: forbidden, not not_assignee.
    $response = apiAs($cast->alex)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'in_progress', 'note' => 'Reopening to look again.']);

    Responses::rejected($response, 403, [
        'message' => "Only the requester can move {$serviceRequest->number} to In Progress.",
        'code' => 'forbidden',
    ], $serviceRequest, $before);

    // Positive control: the owner reopens it.
    apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'in_progress', 'note' => 'The Wi-Fi still drops every few minutes.'])
        ->assertOk()
        ->assertJsonPath('data.state', 'in_progress');
})->group('f5', 'f7');

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 the role and the assignment come before a missing required note', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('in_progress');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Another agent asks Put on Hold without its required note: not_assignee, not the 422.
    $response = apiAs($cast->alex)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'on_hold']);

    Responses::rejected($response, 403, Expected::notAssignee($serviceRequest, $cast->avery), $serviceRequest, $before);

    // The owner asks Resolve Request without its required note: forbidden, not the 422.
    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'resolved']);

    Responses::rejected($response, 403, [
        'message' => "Only the assigned agent can move {$serviceRequest->number} to Resolved.",
        'code' => 'forbidden',
    ], $serviceRequest, $before);

    // Positive control: the assigned agent gets the 422, and then succeeds with a note.
    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'on_hold']);

    Responses::rejected($response, 422, Expected::invalidField('note', 'Enter a note explaining why the request is on hold.'), $serviceRequest, $before);

    apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'on_hold', 'note' => 'Waiting for a replacement network card.'])
        ->assertOk()
        ->assertJsonPath('data.state', 'on_hold');
})->group('f5', 'f7');

// T-030 | Should | M3 | R5.3, R7.7
test('T-030 the final state comes before the no-op, and the no-op before already_assigned', function () {
    $cast = Cast::create();
    $closed = $cast->requestIn('closed');
    $new = $cast->requestIn('new');
    $this->travel(5)->minutes();
    $closedBefore = snapshot($closed);
    $newBefore = snapshot($new);

    // Avery still holds the Closed request: request_in_final_state, not the 200 no-op.
    $response = apiAs($cast->avery)->putJson(Responses::assigneeUri($closed));

    Responses::rejected($response, 409, Expected::requestInFinalState($closed, 'closed'), $closed, $closedBefore);

    // Avery holds the New request, and take_over_from names Alex: the 200 no-op, not the stale take-over.
    apiAs($cast->avery)->putJson(Responses::assigneeUri($new), ['take_over_from' => $cast->alex->id])
        ->assertOk()
        ->assertJsonPath('data.assigned_agent.id', $cast->avery->id)
        ->assertJsonPath('data.assigned_at', '2026-12-01T14:00:00Z');

    expect(snapshot($new))->toBe($newBefore);
})->group('f5', 'f7');
