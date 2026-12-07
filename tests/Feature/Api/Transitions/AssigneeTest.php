<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Api\Transitions\Support\Cast;
use Tests\Feature\Api\Transitions\Support\Expected;
use Tests\Feature\Api\Transitions\Support\Responses;

/*
| PUT /api/v1/requests/{id}/assignee: Assign to Me, or Take Over with
| take_over_from (03 Domain and Data Design, Assignment Rules). The assigned
| agent is always the caller, and the state never changes. Riley owns every
| request; Avery and Alex are agents; Robin is another requester.
*/

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

// T-040 | Must | M3 | R4.1, R7.9, R6.7
test('T-040 an agent assigns an unassigned request to themselves', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('new', assigned: false);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->avery)->putJson(Responses::assigneeUri($serviceRequest));

    $response->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('application/json')
        ->and($response->json('data.state'))->toBe('new')
        ->and($response->json('data.assigned_agent'))->toBe([
            'id' => $cast->avery->id,
            'name' => 'Avery Agent',
            'role' => 'agent',
            'email' => 'avery.agent@example.com',
        ])
        ->and($response->json('data.assigned_at'))->toBe('2026-12-01T14:05:00Z')
        ->and($response->json('data.updated_at'))->toBe('2026-12-01T14:05:00Z')
        ->and($response->json('data.actions.assign_to_me'))->toBeFalse()
        ->and($response->json('data.actions.take_over'))->toBeFalse();

    $row = DB::table('service_requests')->where('id', $serviceRequest->id)->first();

    expect($row->state)->toBe('new')
        ->and($row->assigned_agent_id)->toBe($cast->avery->id)
        ->and($row->assigned_at)->toBe('2026-12-01 14:05:00');

    $entries = Responses::entries($serviceRequest);

    expect($entries)->toHaveCount($before['history_count'] + 1)
        ->and(end($entries))->toBe([
            'event' => 'assignee_changed',
            'actor_id' => $cast->avery->id,
            'actor_role' => 'agent',
            'from_state' => null,
            'to_state' => null,
            'from_agent_id' => null,
            'to_agent_id' => $cast->avery->id,
            'note' => null,
            'created_at' => '2026-12-01 14:05:00',
        ]);

    $history = $response->json('data.history');

    expect($history)->toHaveCount($before['history_count'] + 1)
        ->and(end($history))->toMatchArray([
            'event' => 'assignee_changed',
            'actor' => Expected::agent($cast->avery),
            'actor_role' => 'agent',
            'from_agent' => null,
            'to_agent' => Expected::agent($cast->avery),
            'note' => null,
            'created_at' => '2026-12-01T14:05:00Z',
        ]);
})->group('f4', 'f6', 'f7');

// T-041 | Should | M3 | R4.1, R7.6
test('T-041 assigning yourself again is a 200 that changes nothing', function (string $call) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('new');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $payload = $call === 'take over from yourself' ? ['take_over_from' => $cast->avery->id, 'note' => 'Taking it again.'] : [];

    foreach ([1, 2] as $attempt) {
        apiAs($cast->avery)->putJson(Responses::assigneeUri($serviceRequest), $payload)
            ->assertOk()
            ->assertJsonPath('data.assigned_agent.id', $cast->avery->id)
            ->assertJsonPath('data.assigned_at', '2026-12-01T14:00:00Z')
            ->assertJsonPath('data.updated_at', '2026-12-01T14:00:00Z');

        expect(snapshot($serviceRequest))->toBe($before);
    }
})->with(['assign to me', 'take over from yourself'])->group('f4', 'f6', 'f7');

// T-042 | Must | M3 | R4.4, R6.7
test('T-042 Take Over reassigns the request and records both agents and the note', function () {
    $cast = Cast::create();
    $serviceRequest = submitRequest($cast->riley);
    assignToMe($serviceRequest, $cast->alex);
    transition($serviceRequest, $cast->alex, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->avery)->putJson(Responses::assigneeUri($serviceRequest), [
        'take_over_from' => $cast->alex->id,
        'note' => 'Taking over while Alex is away this week.',
    ]);

    $response->assertOk();

    expect($response->json('data.state'))->toBe('in_progress')
        ->and($response->json('data.assigned_agent.id'))->toBe($cast->avery->id)
        ->and($response->json('data.assigned_at'))->toBe('2026-12-01T14:05:00Z')
        ->and($response->json('data.updated_at'))->toBe('2026-12-01T14:05:00Z')
        ->and(DB::table('service_requests')->where('id', $serviceRequest->id)->value('assigned_agent_id'))->toBe($cast->avery->id)
        ->and(DB::table('service_requests')->where('id', $serviceRequest->id)->value('state'))->toBe('in_progress');

    $entries = Responses::entries($serviceRequest);

    expect($entries)->toHaveCount($before['history_count'] + 1)
        ->and(end($entries))->toBe([
            'event' => 'assignee_changed',
            'actor_id' => $cast->avery->id,
            'actor_role' => 'agent',
            'from_state' => null,
            'to_state' => null,
            'from_agent_id' => $cast->alex->id,
            'to_agent_id' => $cast->avery->id,
            'note' => 'Taking over while Alex is away this week.',
            'created_at' => '2026-12-01 14:05:00',
        ]);

    $history = $response->json('data.history');

    expect(end($history))->toMatchArray([
        'event' => 'assignee_changed',
        'actor' => Expected::agent($cast->avery),
        'actor_role' => 'agent',
        'from_agent' => Expected::agent($cast->alex),
        'to_agent' => Expected::agent($cast->avery),
        'note' => 'Taking over while Alex is away this week.',
        'created_at' => '2026-12-01T14:05:00Z',
    ]);
})->group('f4', 'f6');

// T-043 | Should | M3 | R4.3
test('T-043 an agent_id field is ignored, and the caller becomes the assigned agent', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('new', assigned: false);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->avery)->putJson(Responses::assigneeUri($serviceRequest), [
        'agent_id' => $cast->alex->id,
        'assigned_agent_id' => $cast->alex->id,
    ]);

    $response->assertOk()->assertJsonPath('data.assigned_agent.id', $cast->avery->id);

    $entries = Responses::entries($serviceRequest);

    expect(DB::table('service_requests')->where('id', $serviceRequest->id)->value('assigned_agent_id'))->toBe($cast->avery->id)
        ->and($entries)->toHaveCount($before['history_count'] + 1)
        ->and(end($entries)['to_agent_id'])->toBe($cast->avery->id);
})->group('f4');

// T-044 | Must | M3 | R4.2, R3.2
test('T-044 the owning requester gets 403 and another requester 404 when assigning', function (string $call) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('new', assigned: false);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $payload = $call === 'take over' ? ['take_over_from' => $cast->avery->id] : [];

    $response = apiAs($cast->riley)->putJson(Responses::assigneeUri($serviceRequest), $payload);

    Responses::rejected($response, 403, Expected::onlyAgentsAssign(), $serviceRequest, $before);

    $response = apiAs($cast->robin)->putJson(Responses::assigneeUri($serviceRequest), $payload);

    Responses::rejected($response, 404, Expected::requestNotFound(), $serviceRequest, $before);

    // Positive control: an agent assigns it.
    apiAs($cast->avery)->putJson(Responses::assigneeUri($serviceRequest), $payload)
        ->assertOk()
        ->assertJsonPath('data.assigned_agent.id', $cast->avery->id);
})->with(['assign to me', 'take over'])->group('f3', 'f4');

// T-045 | Must | M3 | R4.8
test('T-045 a Closed request cannot be assigned', function (string $caller, string $call) {
    $cast = Cast::create();
    $closed = $cast->requestIn('closed');
    $resolved = $cast->requestIn('resolved');
    $this->travel(5)->minutes();
    $before = snapshot($closed);
    $agent = $caller === 'the assigned agent' ? $cast->avery : $cast->alex;
    $payload = $call === 'take over' ? ['take_over_from' => $cast->avery->id, 'note' => 'Taking this over.'] : [];

    $response = apiAs($agent)->putJson(Responses::assigneeUri($closed), $payload);

    Responses::rejected($response, 409, Expected::requestInFinalState($closed, 'closed'), $closed, $before);

    // Positive control: on a twin that is Resolved, not final, Alex takes it over.
    apiAs($cast->alex)->putJson(Responses::assigneeUri($resolved), ['take_over_from' => $cast->avery->id, 'note' => 'Taking this over.'])
        ->assertOk()
        ->assertJsonPath('data.assigned_agent.id', $cast->alex->id);
})->with([
    'the assigned agent, Assign to Me' => ['the assigned agent', 'assign to me'],
    'another agent, Assign to Me' => ['another agent', 'assign to me'],
    'another agent, Take Over' => ['another agent', 'take over'],
])->group('f4');

// T-046 | Should | M3 | R4.4
test('T-046 a request held by another agent needs a take-over that names them', function () {
    $cast = Cast::create();
    $casey = User::factory()->agent()->create(['name' => 'Casey Agent', 'email' => 'casey.agent@example.com']);
    $serviceRequest = submitRequest($cast->riley);
    assignToMe($serviceRequest, $casey);
    assignToMe($serviceRequest, $cast->alex, $casey->id);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Assign to Me while Alex holds it.
    $response = apiAs($cast->avery)->putJson(Responses::assigneeUri($serviceRequest));

    Responses::rejected($response, 409, Expected::alreadyAssigned($serviceRequest, $cast->alex), $serviceRequest, $before);

    // A take-over from Casey, who held it when Avery last looked.
    $response = apiAs($cast->avery)->putJson(Responses::assigneeUri($serviceRequest), ['take_over_from' => $casey->id]);

    Responses::rejected($response, 409, Expected::staleTakeOver($serviceRequest, $cast->alex), $serviceRequest, $before);

    // Positive control: a take-over from Alex succeeds.
    apiAs($cast->avery)->putJson(Responses::assigneeUri($serviceRequest), ['take_over_from' => $cast->alex->id])
        ->assertOk()
        ->assertJsonPath('data.assigned_agent.id', $cast->avery->id);
})->group('f4');

// T-047 | Must | M3 | R1.9
test('T-047 an unauthenticated assignment is a 401', function (string $call) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('new', assigned: false);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $payload = $call === 'take over' ? ['take_over_from' => $cast->avery->id] : [];

    $response = $this->putJson(Responses::assigneeUri($serviceRequest), $payload);

    Responses::rejected($response, 401, Expected::unauthenticated(), $serviceRequest, $before);

    expect($response->headers->get('WWW-Authenticate'))->toBe('Bearer');

    // Positive control: with a token, the same call is a 200.
    apiAs($cast->avery)->putJson(Responses::assigneeUri($serviceRequest), $payload)
        ->assertOk()
        ->assertJsonPath('data.assigned_agent.id', $cast->avery->id);
})->with(['assign to me', 'take over'])->group('f1', 'f4');
