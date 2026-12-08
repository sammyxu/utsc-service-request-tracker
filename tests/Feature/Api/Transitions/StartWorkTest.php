<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Tests\Feature\Api\Transitions\Support\Cast;
use Tests\Feature\Api\Transitions\Support\Expected;
use Tests\Feature\Api\Transitions\Support\Responses;

/*
| Rule 1, Start Work (03 Domain and Data Design, Start Work and Assignment): any
| agent may start work on an unassigned New request, which assigns it to them in
| the same command and writes two entries, the assignment first. On a request the
| agent already holds it is an ordinary rule with one entry.
*/

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

// T-195 | Must | M3 | R4.9, R5.1, R6.1, R6.7
test('T-195 Start Work on an unassigned New request assigns it to the agent and writes two entries', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('new', assigned: false);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    expect($before['assigned_agent_id'])->toBeNull();

    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), [
        'to_state' => 'in_progress',
        'note' => 'Starting on this now.',
    ]);

    $response->assertOk();

    expect($response->json('data.state'))->toBe('in_progress')
        ->and($response->json('data.state_label'))->toBe('In Progress')
        ->and($response->json('data.assigned_agent.id'))->toBe($cast->avery->id)
        ->and($response->json('data.assigned_at'))->toBe('2026-12-01T14:05:00Z')
        ->and($response->json('data.updated_at'))->toBe('2026-12-01T14:05:00Z')
        ->and($response->json('data.assigned_at'))->toBe($response->json('data.updated_at'));

    $row = DB::table('service_requests')->where('id', $serviceRequest->id)->first();

    expect($row->state)->toBe('in_progress')
        ->and($row->assigned_agent_id)->toBe($cast->avery->id)
        ->and($row->assigned_at)->toBe('2026-12-01 14:05:00')
        ->and($row->assigned_at)->toBe($row->updated_at);

    // Exactly two new entries, the assignment first, both stamped with the command's time.
    $entries = DB::table('history_entries')->where('service_request_id', $serviceRequest->id)->orderBy('id')->get()->all();
    $new = array_slice($entries, $before['history_count']);

    expect($entries)->toHaveCount($before['history_count'] + 2)
        ->and($new[0]->id)->toBeLessThan($new[1]->id)
        ->and($new[0]->created_at)->toBe('2026-12-01 14:05:00')
        ->and($new[1]->created_at)->toBe($new[0]->created_at);

    expect((array) $new[0])->toMatchArray([
        'event' => 'assignee_changed',
        'actor_id' => $cast->avery->id,
        'actor_role' => 'agent',
        'from_state' => null,
        'to_state' => null,
        'from_agent_id' => null,
        'to_agent_id' => $cast->avery->id,
        'note' => null,
    ])->and((array) $new[1])->toMatchArray([
        'event' => 'state_changed',
        'actor_id' => $cast->avery->id,
        'actor_role' => 'agent',
        'from_state' => 'new',
        'to_state' => 'in_progress',
        'from_agent_id' => null,
        'to_agent_id' => null,
        'note' => 'Starting on this now.',
    ]);

    // The response's History ends with the same two entries, in the same order.
    $history = $response->json('data.history');

    expect($history)->toHaveCount($before['history_count'] + 2);

    [$assigned, $started] = array_slice($history, -2);

    expect($assigned)->toMatchArray([
        'id' => $new[0]->id,
        'event' => 'assignee_changed',
        'actor' => Expected::agent($cast->avery),
        'actor_role' => 'agent',
        'from_state' => null,
        'to_state' => null,
        'from_agent' => null,
        'to_agent' => Expected::agent($cast->avery),
        'note' => null,
        'created_at' => '2026-12-01T14:05:00Z',
    ])->and($started)->toMatchArray([
        'id' => $new[1]->id,
        'event' => 'state_changed',
        'actor' => Expected::agent($cast->avery),
        'actor_role' => 'agent',
        'from_state' => 'new',
        'to_state' => 'in_progress',
        'from_agent' => null,
        'to_agent' => null,
        'note' => 'Starting on this now.',
        'created_at' => '2026-12-01T14:05:00Z',
    ]);
})->group('f4', 'f5', 'f6', 'f7');

// T-195 | Must | M3 | R4.9, R5.1, R6.1, R6.7
test('T-195 Start Work on a New request the agent already holds writes one entry and keeps assigned_at', function () {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('new');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    expect($before['assigned_agent_id'])->toBe($cast->avery->id);

    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), [
        'to_state' => 'in_progress',
        'note' => 'Starting on this now.',
    ]);

    Responses::stateChanged($response, $serviceRequest, $cast->avery, 'new', 'in_progress', 'Starting on this now.', $before['history_count']);

    // Assigned at 14:00 by Assign to Me; the state change five minutes later leaves that alone.
    expect($response->json('data.assigned_agent.id'))->toBe($cast->avery->id)
        ->and($response->json('data.assigned_at'))->toBe('2026-12-01T14:00:00Z')
        ->and($response->json('data.updated_at'))->toBe('2026-12-01T14:05:00Z')
        ->and(DB::table('service_requests')->where('id', $serviceRequest->id)->value('assigned_at'))->toBe('2026-12-01 14:00:00');
})->group('f4', 'f5', 'f6', 'f7');
