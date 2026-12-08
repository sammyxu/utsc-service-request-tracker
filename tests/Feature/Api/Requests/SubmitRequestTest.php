<?php

declare(strict_types=1);

use App\Models\HistoryEntry;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Api\Requests\Support\Arrange;

/*
| POST /api/v1/requests: a requester submits a request (04 API Design, Endpoints
| and Request Representation; F02 Submit a Request).
*/

// T-050 | Must | M3 | R2.1, R2.7, R2.8, R2.10, R7.4
test('T-050 a requester creates a request: 201 with Location, a number, New, the requester, no agent, the dates and one created entry', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();

    $response = apiAs($riley)->postJson('/api/v1/requests', Arrange::body());

    $response->assertCreated();
    $serviceRequest = ServiceRequest::query()->sole();
    $entry = HistoryEntry::query()->sole();
    $url = "http://localhost/api/v1/requests/{$serviceRequest->id}";

    expect($response->headers->get('Location'))->toBe($url)
        ->and($response->headers->get('Content-Type'))->toBe('application/json');

    // The whole resource, exactly: every key present, null when empty. A requester
    // sees no email addresses, and has no actions on a New request.
    expect(Arrange::canonical($response->json()))->toBe(Arrange::canonical(['data' => [
        'id' => $serviceRequest->id,
        'number' => sprintf('SR-%04d', $serviceRequest->id),
        'title' => 'Printer on the third floor jams',
        'description' => 'The printer by room 310 jams on every second page since Monday.',
        'category' => 'hardware',
        'category_label' => 'Hardware',
        'priority' => 'medium',
        'priority_label' => 'Medium',
        'state' => 'new',
        'state_label' => 'New',
        'requester' => ['id' => $riley->id, 'name' => $riley->name, 'role' => 'requester'],
        'assigned_agent' => null,
        'created_at' => '2026-12-01T14:00:00Z',
        'updated_at' => '2026-12-01T14:00:00Z',
        'assigned_at' => null,
        'resolved_at' => null,
        'closed_at' => null,
        'actions' => ['assign_to_me' => false, 'take_over' => false, 'transitions' => []],
        'links' => ['self' => $url, 'history' => "{$url}/history"],
        'history' => [[
            'id' => $entry->id,
            'event' => 'created',
            'actor' => ['id' => $riley->id, 'name' => $riley->name, 'role' => 'requester'],
            'actor_role' => 'requester',
            'from_state' => null,
            'from_state_label' => null,
            'to_state' => 'new',
            'to_state_label' => 'New',
            'from_agent' => null,
            'to_agent' => null,
            'note' => null,
            'created_at' => '2026-12-01T14:00:00Z',
        ]],
    ]]));

    // The database agrees: one row owned by the caller, and its one created entry.
    $row = DB::table('service_requests')->where('id', $serviceRequest->id)->first();
    expect($row?->state)->toBe('new')
        ->and($row?->requester_id)->toBe($riley->id)
        ->and($row?->assigned_agent_id)->toBeNull()
        ->and($row?->assigned_at)->toBeNull()
        ->and($row?->resolved_at)->toBeNull()
        ->and($row?->closed_at)->toBeNull()
        ->and($entry->service_request_id)->toBe($serviceRequest->id)
        ->and($entry->event->value)->toBe('created')
        ->and($entry->actor_id)->toBe($riley->id);
})->group('f2', 'f7');

// T-052 | Must | M3 | R2.7
test('T-052 server-owned fields in the body are ignored', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $robin = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    $response = apiAs($riley)->postJson('/api/v1/requests', Arrange::body([
        'state' => 'closed',
        'requester_id' => $robin->id,
        'assigned_agent_id' => $avery->id,
        'id' => 999,
        'number' => 'SR-0999',
        'created_at' => '2020-01-01T00:00:00Z',
    ]));

    $response->assertCreated();
    $serviceRequest = ServiceRequest::query()->sole();

    expect($serviceRequest->id)->not->toBe(999)
        ->and($response->json('data.id'))->toBe($serviceRequest->id)
        ->and($response->json('data.number'))->toBe(sprintf('SR-%04d', $serviceRequest->id))
        ->and($response->json('data.state'))->toBe('new')
        ->and($response->json('data.requester.id'))->toBe($riley->id)
        ->and($response->json('data.assigned_agent'))->toBeNull()
        ->and($response->json('data.assigned_at'))->toBeNull()
        ->and($response->json('data.created_at'))->toBe('2026-12-01T14:00:00Z');

    $row = DB::table('service_requests')->where('id', $serviceRequest->id)->first();
    expect($row?->state)->toBe('new')
        ->and($row?->requester_id)->toBe($riley->id)
        ->and($row?->assigned_agent_id)->toBeNull()
        ->and($serviceRequest->created_at?->toIso8601ZuluString())->toBe('2026-12-01T14:00:00Z')
        ->and(DB::table('service_requests')->where('id', 999)->exists())->toBeFalse()
        ->and(HistoryEntry::query()->count())->toBe(1);
})->group('f2');

// T-061 | Must | M3 | R2.9, R1.5
test('T-061 an agent cannot create a request: 403 forbidden with the policy message, and nothing is written', function (array $body) {
    $avery = User::factory()->agent()->create();
    $riley = User::factory()->requester()->create();

    // Authorization comes before validation, so an agent's invalid body is refused the same way.
    expect(apiAs($avery)->postJson('/api/v1/requests', $body))
        ->toBeApiError(403, 'forbidden', 'Only requesters can submit requests.');

    expect(ServiceRequest::query()->count())->toBe(0)
        ->and(HistoryEntry::query()->count())->toBe(0);

    // Positive control: a requester sending a valid body succeeds.
    apiAs($riley)->postJson('/api/v1/requests', Arrange::body())->assertCreated();

    expect(ServiceRequest::query()->sole()->requester_id)->toBe($riley->id);
})->with([
    'a valid body' => [Arrange::body()],
    'an invalid body' => [['title' => 'Hi', 'category' => 'printer']],
])->group('f1', 'f2');
