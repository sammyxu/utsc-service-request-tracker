<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\HistoryEntry;
use App\Models\ServiceRequest;
use App\Models\User;
use Tests\Feature\Api\Requests\Support\Arrange;

/*
| GET /api/v1/requests/{id}: one request with its actions and history (04 API
| Design, Request Representation and Field Rules).
*/

// T-051 | Must | M3 | R7.3, R7.4, R3.5
test('T-051 the Location URL from create returns the same resource', function () {
    $riley = User::factory()->requester()->create();

    $created = apiAs($riley)->postJson('/api/v1/requests', Arrange::body())->assertCreated();
    $location = (string) $created->headers->get('Location');

    $read = apiAs($riley)->getJson($location)->assertOk();

    expect(Arrange::canonical($read->json()))->toBe(Arrange::canonical($created->json()))
        ->and($read->json('data.links.self'))->toBe($location);
})->group('f3', 'f7');

// T-051 | Must | M3 | R7.3, R7.4, R3.5
test('T-051 the owner and an agent get 200 with every field, the actions and the history oldest first', function (string $viewer) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();

    // Submitted at 14:00, assigned at 14:05, started at 14:10, put on hold at 14:15.
    $serviceRequest = submitRequest($riley, 'Laptop will not connect to the Wi-Fi');
    $this->travel(5)->minutes();
    assignToMe($serviceRequest, $avery);
    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::OnHold, '  Waiting for a replacement adapter.  ');
    $this->travel(5)->minutes();

    $caller = ['owner' => $riley, 'another agent' => $alex][$viewer];
    $agentCaller = $caller->id === $alex->id;
    $entries = HistoryEntry::query()->orderBy('id')->pluck('id')->all();
    $url = "http://localhost/api/v1/requests/{$serviceRequest->id}";
    $agentWithoutEmail = Arrange::person($avery, false);

    $response = apiAs($caller)->getJson("/api/v1/requests/{$serviceRequest->id}");

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toBe('application/json');

    expect(Arrange::canonical($response->json()))->toBe(Arrange::canonical(['data' => [
        'id' => $serviceRequest->id,
        'number' => sprintf('SR-%04d', $serviceRequest->id),
        'title' => 'Laptop will not connect to the Wi-Fi',
        'description' => 'Since this morning my laptop says it cannot connect to the campus Wi-Fi.',
        'category' => 'network',
        'category_label' => 'Network',
        'priority' => 'high',
        'priority_label' => 'High',
        'state' => 'on_hold',
        'state_label' => 'On Hold',
        'requester' => Arrange::person($riley, $agentCaller),
        'assigned_agent' => Arrange::person($avery, $agentCaller),
        'created_at' => '2026-12-01T14:00:00Z',
        'updated_at' => '2026-12-01T14:15:00Z',
        'assigned_at' => '2026-12-01T14:05:00Z',
        'resolved_at' => null,
        'closed_at' => null,
        // Neither the owner nor another agent can change an On Hold request held by
        // Avery; another agent may take it over.
        'actions' => ['assign_to_me' => false, 'take_over' => $agentCaller, 'transitions' => []],
        'links' => ['self' => $url, 'history' => "{$url}/history"],
        // Oldest first; history people never carry email.
        'history' => [
            [
                'id' => $entries[0],
                'event' => 'created',
                'actor' => Arrange::person($riley, false),
                'actor_role' => 'requester',
                'from_state' => null,
                'from_state_label' => null,
                'to_state' => 'new',
                'to_state_label' => 'New',
                'from_agent' => null,
                'to_agent' => null,
                'note' => null,
                'created_at' => '2026-12-01T14:00:00Z',
            ],
            [
                'id' => $entries[1],
                'event' => 'assignee_changed',
                'actor' => $agentWithoutEmail,
                'actor_role' => 'agent',
                'from_state' => null,
                'from_state_label' => null,
                'to_state' => null,
                'to_state_label' => null,
                'from_agent' => null,
                'to_agent' => $agentWithoutEmail,
                'note' => null,
                'created_at' => '2026-12-01T14:05:00Z',
            ],
            [
                'id' => $entries[2],
                'event' => 'state_changed',
                'actor' => $agentWithoutEmail,
                'actor_role' => 'agent',
                'from_state' => 'new',
                'from_state_label' => 'New',
                'to_state' => 'in_progress',
                'to_state_label' => 'In Progress',
                'from_agent' => null,
                'to_agent' => null,
                'note' => null,
                'created_at' => '2026-12-01T14:10:00Z',
            ],
            [
                'id' => $entries[3],
                'event' => 'state_changed',
                'actor' => $agentWithoutEmail,
                'actor_role' => 'agent',
                'from_state' => 'in_progress',
                'from_state_label' => 'In Progress',
                'to_state' => 'on_hold',
                'to_state_label' => 'On Hold',
                'from_agent' => null,
                'to_agent' => null,
                'note' => 'Waiting for a replacement adapter.',
                'created_at' => '2026-12-01T14:15:00Z',
            ],
        ],
    ]]));
})->with(['owner', 'another agent'])->group('f3', 'f6', 'f7');

// T-051 | Must | M3 | R7.3, R7.4, R3.5
test('T-051 the assigned agent sees the rules they can use now, and a Closed request shows every date', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    $onHold = Arrange::requestIn(ServiceRequestState::OnHold, $riley, $avery);

    expect(apiAs($avery)->getJson("/api/v1/requests/{$onHold->id}")->assertOk()->json('data.actions'))->toBe([
        'assign_to_me' => false,
        'take_over' => false,
        'transitions' => [
            ['to_state' => 'in_progress', 'to_state_label' => 'In Progress', 'action' => 'resume', 'label' => 'Resume Work', 'note_required' => false],
        ],
    ]);

    // Submitted and started at 14:00, resolved at 14:05, confirmed by Riley at 14:10.
    $closed = submitRequest($riley);
    transition($closed, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    transition($closed, $avery, ServiceRequestState::Resolved, 'Replaced the network card.');
    $this->travel(5)->minutes();
    transition($closed, $riley, ServiceRequestState::Closed);

    $data = apiAs($riley)->getJson("/api/v1/requests/{$closed->id}")->assertOk()->json('data');

    expect($data['state'])->toBe('closed')
        ->and($data['state_label'])->toBe('Closed')
        ->and($data['created_at'])->toBe('2026-12-01T14:00:00Z')
        ->and($data['assigned_at'])->toBe('2026-12-01T14:00:00Z')
        ->and($data['resolved_at'])->toBe('2026-12-01T14:05:00Z')
        ->and($data['closed_at'])->toBe('2026-12-01T14:10:00Z')
        ->and($data['updated_at'])->toBe('2026-12-01T14:10:00Z')
        ->and($data['actions'])->toBe(['assign_to_me' => false, 'take_over' => false, 'transitions' => []])
        ->and(array_column($data['history'], 'event'))->toBe(['created', 'assignee_changed', 'state_changed', 'state_changed', 'state_changed'])
        ->and(array_column($data['history'], 'to_state'))->toBe(['new', null, 'in_progress', 'resolved', 'closed']);

    expect(ServiceRequest::query()->count())->toBe(2);
})->group('f3', 'f7');

// T-051 | Must | M3 | R7.3, R7.4, R3.5
// 04's Curl Walkthrough, step 5: a New, unassigned request offers an agent Assign
// to Me and only Start Work, because starting work on it assigns it to them.
test('T-051 an agent viewing an unassigned New request may assign it to themselves or start work', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    $serviceRequest = submitRequest($riley);

    $data = apiAs($avery)->getJson("/api/v1/requests/{$serviceRequest->id}")->assertOk()->json('data');

    expect($data['state'])->toBe('new')
        ->and($data['assigned_agent'])->toBeNull()
        ->and($data['actions'])->toBe([
            'assign_to_me' => true,
            'take_over' => false,
            'transitions' => [
                ['to_state' => 'in_progress', 'to_state_label' => 'In Progress', 'action' => 'start', 'label' => 'Start Work', 'note_required' => false],
            ],
        ]);
})->group('f3', 'f7');

// T-051 | Must | M3 | R7.3, R7.4, R3.5
// A final request cannot be assigned, so another agent is offered no Take Over,
// though Avery still holds it.
test('T-051 another agent viewing a Closed request held by someone else gets no actions', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();

    $closed = Arrange::requestIn(ServiceRequestState::Closed, $riley, $avery);

    $data = apiAs($alex)->getJson("/api/v1/requests/{$closed->id}")->assertOk()->json('data');

    expect($data['state'])->toBe('closed')
        ->and($data['assigned_agent']['id'])->toBe($avery->id)
        ->and($data['actions'])->toBe(['assign_to_me' => false, 'take_over' => false, 'transitions' => []]);
})->group('f3', 'f7');
