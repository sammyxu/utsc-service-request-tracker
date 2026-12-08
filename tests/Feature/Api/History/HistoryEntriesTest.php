<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\HistoryEntry;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
| What each history entry records and shows (03 Domain and Data Design, Event
| Types and API Shape; 04 API Design, Request Representation). People in history
| are {id, name, role}, never with an email, whoever asks.
*/

/**
 * A person as history shows them.
 *
 * @return array{id: int, name: string, role: string}
 */
$person = fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role->value];

// T-100 | Must | M3 | R2.8, R6.7
// Submitting through the API writes one created entry: no previous state, then New,
// by the requester, with no note. The create response embeds it, and the history
// endpoint returns the same list to the owner and to an agent.
test('T-100 creation is recorded with no previous state, then New, by the requester', function () use ($person) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    $response = apiAs($riley)->postJson('/api/v1/requests', [
        'title' => 'Request a docking station for my laptop',
        'description' => 'I need a docking station so I can use two monitors at my desk.',
        'category' => 'hardware',
        'priority' => 'low',
    ]);

    $response->assertCreated();

    $entry = HistoryEntry::query()->sole();
    $expected = [[
        'id' => $entry->id,
        'event' => 'created',
        'actor' => $person($riley),
        'actor_role' => 'requester',
        'from_state' => null,
        'from_state_label' => null,
        'to_state' => 'new',
        'to_state_label' => 'New',
        'from_agent' => null,
        'to_agent' => null,
        'note' => null,
        'created_at' => '2026-12-01T14:00:00Z',
    ]];

    expect($response->json('data.history'))->toBe($expected);

    $serviceRequest = ServiceRequest::query()->sole();
    $historyUrl = "/api/v1/requests/{$serviceRequest->id}/history";

    expect(apiAs($riley)->getJson($historyUrl)->assertOk()->json('data'))->toBe($expected)
        ->and(apiAs($avery)->getJson($historyUrl)->assertOk()->json('data'))->toBe($expected);

    // The row itself: the actor is the requester, and the state columns say none, then New.
    expect((array) DB::table('history_entries')->sole())->toMatchArray([
        'service_request_id' => $serviceRequest->id,
        'event' => 'created',
        'actor_id' => $riley->id,
        'actor_role' => 'requester',
        'from_state' => null,
        'to_state' => 'new',
        'from_agent_id' => null,
        'to_agent_id' => null,
        'note' => null,
        'created_at' => '2026-12-01 14:00:00',
    ]);
})->group('f2', 'f6');

// T-101 | Should | M3 | R6.7
// Assign to Me records no previous agent and the caller as the new one; Take Over
// records the agent it was taken from, the caller, and the note. The actor is the
// agent who called each time.
test('T-101 assignment and take-over entries record the previous and new agent and the actor', function () use ($person) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    $assigneeUrl = "/api/v1/requests/{$serviceRequest->id}/assignee";

    $this->travel(5)->minutes();
    apiAs($avery)->putJson($assigneeUrl)->assertOk();

    $this->travel(5)->minutes();
    apiAs($alex)->putJson($assigneeUrl, [
        'take_over_from' => $avery->id,
        'note' => 'Taking over while Avery is away this week.',
    ])->assertOk();

    [$created, $assigned, $takenOver] = $serviceRequest->history()->get()->all();

    $history = apiAs($riley)->getJson("/api/v1/requests/{$serviceRequest->id}/history")->assertOk()->json('data');

    expect($history)->toHaveCount(3)
        ->and($history[0]['event'])->toBe('created')
        ->and($history[1])->toBe([
            'id' => $assigned->id,
            'event' => 'assignee_changed',
            'actor' => $person($avery),
            'actor_role' => 'agent',
            'from_state' => null,
            'from_state_label' => null,
            'to_state' => null,
            'to_state_label' => null,
            'from_agent' => null,
            'to_agent' => $person($avery),
            'note' => null,
            'created_at' => '2026-12-01T14:05:00Z',
        ])
        ->and($history[2])->toBe([
            'id' => $takenOver->id,
            'event' => 'assignee_changed',
            'actor' => $person($alex),
            'actor_role' => 'agent',
            'from_state' => null,
            'from_state_label' => null,
            'to_state' => null,
            'to_state_label' => null,
            'from_agent' => $person($avery),
            'to_agent' => $person($alex),
            'note' => 'Taking over while Avery is away this week.',
            'created_at' => '2026-12-01T14:10:00Z',
        ]);

    // An agent reads the same entries: history people carry no email for agents either.
    expect(apiAs($avery)->getJson("/api/v1/requests/{$serviceRequest->id}/history")->assertOk()->json('data'))
        ->toBe($history);

    // The rows agree, and the state never changed.
    expect([$created->event->value, $assigned->from_agent_id, $assigned->to_agent_id, $assigned->actor_id])
        ->toBe(['created', null, $avery->id, $avery->id])
        ->and([$takenOver->from_agent_id, $takenOver->to_agent_id, $takenOver->actor_id])
        ->toBe([$avery->id, $alex->id, $alex->id])
        ->and($serviceRequest->refresh()->state)->toBe(ServiceRequestState::New);
})->group('f6');

// T-103 | Must | M3 | R6.2, R6.3, R6.5, R6.8
// A state change through the API, with server-owned fields forged in the body. The
// entry exposes exactly its documented fields: the actor and role are the caller's,
// the time is the server's (equal to the request's updated_at), the states are the
// change's, and the note is as typed, trimmed, with its line break kept.
test('T-103 each entry exposes the actor, actor role, time, previous state, new state and note', function () use ($person) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);

    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);

    $this->travel(5)->minutes();
    $response = apiAs($avery)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", [
        'to_state' => 'on_hold',
        'note' => "  Waiting for a replacement part.\nIt should arrive on Monday.  ",
        'expected_state' => 'in_progress',
        // Server-owned: ignored.
        'actor_id' => $riley->id,
        'actor_role' => 'requester',
        'from_state' => 'resolved',
        'created_at' => '2020-01-01T00:00:00Z',
    ]);

    $response->assertOk();

    $entry = $serviceRequest->history()->get()->last();
    $history = $response->json('data.history');

    expect(end($history))->toBe([
        'id' => $entry->id,
        'event' => 'state_changed',
        'actor' => $person($avery),
        'actor_role' => 'agent',
        'from_state' => 'in_progress',
        'from_state_label' => 'In Progress',
        'to_state' => 'on_hold',
        'to_state_label' => 'On Hold',
        'from_agent' => null,
        'to_agent' => null,
        'note' => "Waiting for a replacement part.\nIt should arrive on Monday.",
        'created_at' => '2026-12-01T14:10:00Z',
    ])
        ->and($response->json('data.updated_at'))->toBe('2026-12-01T14:10:00Z');

    // Every entry, of every event, has exactly the documented keys, in this order.
    expect(array_column($history, 'event'))->toBe(['created', 'assignee_changed', 'state_changed', 'state_changed']);

    foreach ($history as $item) {
        expect(array_keys($item))->toBe([
            'id', 'event', 'actor', 'actor_role', 'from_state', 'from_state_label', 'to_state', 'to_state_label',
            'from_agent', 'to_agent', 'note', 'created_at',
        ])
            ->and(array_keys($item['actor']))->toBe(['id', 'name', 'role']);
    }

    // The stored row agrees: the server chose the actor and the time.
    expect((array) DB::table('history_entries')->where('id', $entry->id)->first())->toMatchArray([
        'actor_id' => $avery->id,
        'actor_role' => 'agent',
        'from_state' => 'in_progress',
        'to_state' => 'on_hold',
        'created_at' => '2026-12-01 14:10:00',
    ]);
})->group('f6');
