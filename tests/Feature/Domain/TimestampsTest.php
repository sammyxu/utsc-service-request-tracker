<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;

/**
 * @return array{assigned_at: ?string, resolved_at: ?string, closed_at: ?string, updated_at: ?string}
 */
function datesOf(ServiceRequest $serviceRequest): array
{
    return [
        'assigned_at' => $serviceRequest->assigned_at?->toIso8601ZuluString(),
        'resolved_at' => $serviceRequest->resolved_at?->toIso8601ZuluString(),
        'closed_at' => $serviceRequest->closed_at?->toIso8601ZuluString(),
        'updated_at' => $serviceRequest->updated_at?->toIso8601ZuluString(),
    ];
}

// T-035 | Should | M1 | R3.6
test('T-035 resolved_at is set on Resolved and cleared on reopen, closed_at is set on Closed only, and assigned_at on assignment', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    $serviceRequest = submitRequest($riley);
    expect(datesOf($serviceRequest))->toBe(['assigned_at' => null, 'resolved_at' => null, 'closed_at' => null, 'updated_at' => '2026-12-01T14:00:00Z'])
        ->and($serviceRequest->created_at?->toIso8601ZuluString())->toBe('2026-12-01T14:00:00Z');

    $this->travel(5)->minutes();
    expect(datesOf(assignToMe($serviceRequest, $avery)))
        ->toBe(['assigned_at' => '2026-12-01T14:05:00Z', 'resolved_at' => null, 'closed_at' => null, 'updated_at' => '2026-12-01T14:05:00Z']);

    // Start Work on a request Avery already holds keeps assigned_at.
    $this->travel(5)->minutes();
    expect(datesOf(transition($serviceRequest, $avery, ServiceRequestState::InProgress)))
        ->toBe(['assigned_at' => '2026-12-01T14:05:00Z', 'resolved_at' => null, 'closed_at' => null, 'updated_at' => '2026-12-01T14:10:00Z']);

    $this->travel(5)->minutes();
    expect(datesOf(transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.')))
        ->toBe(['assigned_at' => '2026-12-01T14:05:00Z', 'resolved_at' => '2026-12-01T14:15:00Z', 'closed_at' => null, 'updated_at' => '2026-12-01T14:15:00Z']);

    $this->travel(5)->minutes();
    expect(datesOf(transition($serviceRequest, $riley, ServiceRequestState::InProgress, 'It still drops every hour.')))
        ->toBe(['assigned_at' => '2026-12-01T14:05:00Z', 'resolved_at' => null, 'closed_at' => null, 'updated_at' => '2026-12-01T14:20:00Z']);

    $this->travel(5)->minutes();
    expect(datesOf(transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the access point as well.')))
        ->toBe(['assigned_at' => '2026-12-01T14:05:00Z', 'resolved_at' => '2026-12-01T14:25:00Z', 'closed_at' => null, 'updated_at' => '2026-12-01T14:25:00Z']);

    // Confirm Resolution keeps resolved_at and sets closed_at.
    $this->travel(5)->minutes();
    expect(datesOf(transition($serviceRequest, $riley, ServiceRequestState::Closed)))
        ->toBe(['assigned_at' => '2026-12-01T14:05:00Z', 'resolved_at' => '2026-12-01T14:25:00Z', 'closed_at' => '2026-12-01T14:30:00Z', 'updated_at' => '2026-12-01T14:30:00Z']);
})->group('f3', 'f5');

// T-035 | Should | M1 | R3.6, R4.9
test('T-035 a Start Work that assigns an unassigned request sets assigned_at to the command time', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);

    $this->travel(5)->minutes();
    expect(datesOf(transition($serviceRequest, $avery, ServiceRequestState::InProgress)))
        ->toBe(['assigned_at' => '2026-12-01T14:05:00Z', 'resolved_at' => null, 'closed_at' => null, 'updated_at' => '2026-12-01T14:05:00Z']);

    // An agent's Close Request sets closed_at too.
    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Reset the network settings.');
    $this->travel(5)->minutes();
    expect(datesOf(transition($serviceRequest, $avery, ServiceRequestState::Closed)))
        ->toBe(['assigned_at' => '2026-12-01T14:05:00Z', 'resolved_at' => '2026-12-01T14:10:00Z', 'closed_at' => '2026-12-01T14:15:00Z', 'updated_at' => '2026-12-01T14:15:00Z']);
})->group('f3', 'f5');

// T-035 | Should | M1 | R3.6, R4.4
test('T-035 a Take Over moves assigned_at to the take-over time', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    assignToMe($serviceRequest, $alex);

    $this->travel(5)->minutes();
    expect(datesOf(assignToMe($serviceRequest, $avery, takeOverFrom: $alex->id)))
        ->toBe(['assigned_at' => '2026-12-01T14:05:00Z', 'resolved_at' => null, 'closed_at' => null, 'updated_at' => '2026-12-01T14:05:00Z']);
})->group('f3', 'f4');
