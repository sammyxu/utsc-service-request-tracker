<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Tests\Feature\Api\Transitions\Support\Cast;
use Tests\Feature\Api\Transitions\Support\Expected;
use Tests\Feature\Api\Transitions\Support\Responses;
use Tests\Support\LifecycleFixture;

/*
| Who may make which change (03 Domain and Data Design, Every Ordered Pair by
| Caller): requesters act only on their own Resolved requests, with Confirm
| Resolution and Reopen Request; agents never reopen. Riley owns every request,
| and Avery is its assigned agent unless a case says it is unassigned.
*/

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

// T-023 | Must | M3 | R1.5, R5.7
test('T-023 the owning requester is refused on an agent-only pair of an assigned request', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('on_hold');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'in_progress', 'note' => 'I would like this looked at again.']);

    Responses::rejected($response, 403, [
        'message' => "Only the assigned agent can move {$serviceRequest->number} to In Progress.",
        'code' => 'forbidden',
    ], $serviceRequest, $before);

    // Positive control: the assigned agent resumes work.
    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'in_progress']);

    Responses::stateChanged($response, $serviceRequest, $cast->avery, 'on_hold', 'in_progress', null, $before['history_count']);
})->group('f1', 'f5');

// T-023 | Must | M3 | R1.5, R5.7
test('T-023 the owning requester is refused Start Work on an unassigned New request', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('new', assigned: false);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'in_progress']);

    Responses::rejected($response, 403, [
        'message' => "Only an agent can move {$serviceRequest->number} to In Progress.",
        'code' => 'forbidden',
    ], $serviceRequest, $before);

    // Positive control: any agent may start work on it while it is unassigned.
    apiAs($cast->alex)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'in_progress'])
        ->assertOk()
        ->assertJsonPath('data.state', 'in_progress')
        ->assertJsonPath('data.assigned_agent.id', $cast->alex->id);
})->group('f1', 'f5');

// T-023 | Must | M3 | R1.5, R5.7
test('T-023 the owning requester is allowed on the requester rules', function (string $to, ?string $note) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('resolved');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $to, 'note' => $note]);

    Responses::stateChanged($response, $serviceRequest, $cast->riley, 'resolved', $to, $note, $before['history_count']);
})->with([
    'Confirm Resolution' => ['closed', null],
    'Reopen Request' => ['in_progress', 'The Wi-Fi still drops every few minutes.'],
])->group('f1', 'f5');

// T-037 | Should | M3 | R5.1
test('T-037 the owner confirms the resolution, and the entry is the requester\'s', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('resolved');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), [
        'to_state' => 'closed',
        'note' => 'Thanks, it works again.',
    ]);

    Responses::stateChanged($response, $serviceRequest, $cast->riley, 'resolved', 'closed', 'Thanks, it works again.', $before['history_count']);

    // Confirming sets closed_at, keeps resolved_at and keeps the assigned agent.
    $history = $response->json('data.history');

    expect($response->json('data.closed_at'))->toBe('2026-12-01T14:05:00Z')
        ->and($response->json('data.resolved_at'))->toBe('2026-12-01T14:00:00Z')
        ->and($response->json('data.assigned_agent.id'))->toBe($cast->avery->id)
        ->and(end($history))->toMatchArray([
            'actor' => ['id' => $cast->riley->id, 'name' => 'Riley Requester', 'role' => 'requester'],
            'actor_role' => 'requester',
        ]);
})->group('f5', 'f6');

// T-037 | Should | M3 | R5.1
test('T-037 the owner reopens with a note, and the entry is the requester\'s', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('resolved');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), [
        'to_state' => 'in_progress',
        'note' => 'The Wi-Fi still drops every few minutes.',
    ]);

    Responses::stateChanged($response, $serviceRequest, $cast->riley, 'resolved', 'in_progress', 'The Wi-Fi still drops every few minutes.', $before['history_count']);

    // Reopening clears resolved_at and keeps the assigned agent.
    expect($response->json('data.resolved_at'))->toBeNull()
        ->and($response->json('data.closed_at'))->toBeNull()
        ->and($response->json('data.assigned_agent.id'))->toBe($cast->avery->id)
        ->and(DB::table('service_requests')->where('id', $serviceRequest->id)->value('resolved_at'))->toBeNull();

    $history = $response->json('data.history');

    expect(end($history))->toMatchArray([
        'actor' => ['id' => $cast->riley->id, 'name' => 'Riley Requester', 'role' => 'requester'],
        'actor_role' => 'requester',
    ]);
})->group('f5', 'f6');

// T-196 | Should | M3 | R5.7, R5.2
test('T-196 the assigned agent cannot reopen a resolved request, and the owner then can', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('resolved');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), [
        'to_state' => 'in_progress',
        'note' => 'Reopening to check the access point again.',
    ]);

    Responses::rejected($response, 403, [
        'message' => "Only the requester can move {$serviceRequest->number} to In Progress.",
        'code' => 'forbidden',
    ], $serviceRequest, $before);

    // Positive control: the owning requester reopens it with a note.
    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), [
        'to_state' => 'in_progress',
        'note' => 'The Wi-Fi still drops every few minutes.',
    ]);

    Responses::stateChanged($response, $serviceRequest, $cast->riley, 'resolved', 'in_progress', 'The Wi-Fi still drops every few minutes.', $before['history_count']);
})->group('f5');

// T-197 | Should | M3 | R1.5, R5.7
test('T-197 the owner is offered nothing and refused everything before Resolved', function (string $state, bool $assigned, string $to) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn($state, $assigned);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // The premise: the fixture gives requesters no rule out of this state.
    expect(Expected::hasRuleFor($state, $to, 'requester'))->toBeFalse();

    apiAs($cast->riley)->getJson(Responses::showUri($serviceRequest))
        ->assertOk()
        ->assertJsonPath('data.actions.transitions', []);

    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $to, 'note' => 'Riley tries to make this change.']);

    if (LifecycleFixture::rowsBetween($state, $to) !== []) {
        Responses::rejected($response, 403, Expected::forbidden($serviceRequest, $state, $to, ! $assigned), $serviceRequest, $before);
    } else {
        Responses::rejected($response, 409, Expected::invalidTransition($serviceRequest, $state, $to), $serviceRequest, $before);
    }
})->with([
    'New, unassigned' => ['new', false],
    'New, assigned' => ['new', true],
    'In Progress' => ['in_progress', true],
    'On Hold' => ['on_hold', true],
])->with(LifecycleFixture::states())->group('f1', 'f5');

// T-197 | Should | M3 | R1.5, R5.7
test('T-197 the owner\'s two rules succeed once the request is resolved', function (string $to, ?string $note) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('resolved');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $offered = apiAs($cast->riley)->getJson(Responses::showUri($serviceRequest))->assertOk()->json('data.actions.transitions');

    expect(array_column($offered, 'to_state'))->toContain($to);

    $response = apiAs($cast->riley)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $to, 'note' => $note]);

    Responses::stateChanged($response, $serviceRequest, $cast->riley, 'resolved', $to, $note, $before['history_count']);
})->with([
    'Confirm Resolution' => ['closed', null],
    'Reopen Request' => ['in_progress', 'The Wi-Fi still drops every few minutes.'],
])->group('f1', 'f5');
