<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;

// T-102 | Must | M3 | R6.4, R6.5
// A scripted lifecycle, built through the actions, from submission to Closed. Two
// moments write two entries in the same second: the Start Work that assigns an
// unassigned request (assignee_changed, then state_changed, from one command), and
// a Take Over followed at once by Put on Hold (two commands). Both history lists,
// the endpoint's and the embedded one, run oldest first, same-second entries in
// the order they were written (created_at, then id), for the owner and for an agent.
test('T-102 history entries run oldest first with an id tie-break across a scripted lifecycle', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();

    // 14:00: Riley submits.
    $serviceRequest = submitRequest($riley);

    // 14:05: Avery starts work on the unassigned request, which assigns it to Avery first.
    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::InProgress, 'Looking at it now.');

    // 14:10: Alex takes it over and puts it on hold in the same second.
    $this->travel(5)->minutes();
    assignToMe($serviceRequest, $alex, takeOverFrom: $avery->id, note: 'Taking over while Avery is away.');
    transition($serviceRequest, $alex, ServiceRequestState::OnHold, 'Waiting for a replacement part.');

    // 14:15 to 14:35: resume, resolve, Riley reopens, resolve again, Riley confirms.
    $this->travel(5)->minutes();
    transition($serviceRequest, $alex, ServiceRequestState::InProgress);

    $this->travel(5)->minutes();
    transition($serviceRequest, $alex, ServiceRequestState::Resolved, 'Replaced the network card.');

    $this->travel(5)->minutes();
    transition($serviceRequest, $riley, ServiceRequestState::InProgress, 'It still drops every hour.');

    $this->travel(5)->minutes();
    transition($serviceRequest, $alex, ServiceRequestState::Resolved, 'Replaced the access point as well.');

    $this->travel(5)->minutes();
    transition($serviceRequest, $riley, ServiceRequestState::Closed, 'Works now, thank you.');

    // [event, actor, from_state, to_state, created_at], oldest first.
    $expected = [
        ['created', $riley->id, null, 'new', '2026-12-01T14:00:00Z'],
        ['assignee_changed', $avery->id, null, null, '2026-12-01T14:05:00Z'],
        ['state_changed', $avery->id, 'new', 'in_progress', '2026-12-01T14:05:00Z'],
        ['assignee_changed', $alex->id, null, null, '2026-12-01T14:10:00Z'],
        ['state_changed', $alex->id, 'in_progress', 'on_hold', '2026-12-01T14:10:00Z'],
        ['state_changed', $alex->id, 'on_hold', 'in_progress', '2026-12-01T14:15:00Z'],
        ['state_changed', $alex->id, 'in_progress', 'resolved', '2026-12-01T14:20:00Z'],
        ['state_changed', $riley->id, 'resolved', 'in_progress', '2026-12-01T14:25:00Z'],
        ['state_changed', $alex->id, 'in_progress', 'resolved', '2026-12-01T14:30:00Z'],
        ['state_changed', $riley->id, 'resolved', 'closed', '2026-12-01T14:35:00Z'],
    ];

    $summarize = fn (array $history): array => array_map(
        fn (array $entry): array => [$entry['event'], $entry['actor']['id'], $entry['from_state'], $entry['to_state'], $entry['created_at']],
        $history,
    );

    foreach ([$riley, $avery] as $reader) {
        $listed = apiAs($reader)->getJson("/api/v1/requests/{$serviceRequest->id}/history")->assertOk()->json('data');
        $embedded = apiAs($reader)->getJson("/api/v1/requests/{$serviceRequest->id}")->assertOk()->json('data.history');

        expect($summarize($listed))->toBe($expected)
            ->and($embedded)->toBe($listed);

        // Ids rise strictly down the list, so the same-second pairs keep the order they were written in.
        $ids = array_column($listed, 'id');
        $ascending = $ids;
        sort($ascending);

        expect($ids)->toBe($ascending)
            ->and(array_unique($ids))->toHaveCount(count($ids));
    }

    // The Start Work pair: the assignment comes first, with the same time as the state change.
    $listed = apiAs($riley)->getJson("/api/v1/requests/{$serviceRequest->id}/history")->json('data');

    expect([$listed[1]['to_agent']['id'], $listed[1]['note'], $listed[2]['note']])
        ->toBe([$avery->id, null, 'Looking at it now.']);
})->group('f6');
