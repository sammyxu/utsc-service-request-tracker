<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Makes the given history insert of this test fail (1 = the next one), as a full
 * disk or a lost connection would.
 */
function failHistoryInsertNumber(int $number): void
{
    $inserts = 0;

    DB::beforeExecuting(function (string $query) use (&$inserts, $number): void {
        if (str_starts_with($query, 'insert into "history_entries"') && ++$inserts === $number) {
            throw new RuntimeException('Simulated failure while writing history.');
        }
    });
}

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

// T-034 | Should | M1 | R6.1, RC.5
test('T-034 a failing history insert rolls the state change back', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    assignToMe($serviceRequest, $avery);
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    failHistoryInsertNumber(1);

    expect(caught(fn () => transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.'))->getMessage())
        ->toBe('Simulated failure while writing history.')
        ->and(snapshot($serviceRequest))->toBe($before);
})->group('f6', 'f7');

// T-034 | Should | M1 | R6.1, RC.5
test('T-034 a failing second entry of a Start Work that assigns rolls back the assignment and its first entry', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // The assignee_changed entry is written; the state_changed entry after it fails.
    failHistoryInsertNumber(2);

    expect(caught(fn () => transition($serviceRequest, $avery, ServiceRequestState::InProgress))->getMessage())
        ->toBe('Simulated failure while writing history.')
        ->and(snapshot($serviceRequest))->toBe($before)
        ->and(DB::table('service_requests')->where('id', $serviceRequest->id)->value('assigned_at'))->toBeNull();
})->group('f6', 'f7');

// T-034 | Should | M1 | R6.1, RC.5
test('T-034 a failing history insert rolls the assignment back', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    failHistoryInsertNumber(1);

    expect(caught(fn () => assignToMe($serviceRequest, $avery))->getMessage())
        ->toBe('Simulated failure while writing history.')
        ->and(snapshot($serviceRequest))->toBe($before);
})->group('f6', 'f7');

// T-034 | Should | M1 | R6.1, RC.5
test('T-034 a failing history insert rolls the submission back', function () {
    $riley = User::factory()->requester()->create();

    failHistoryInsertNumber(1);

    expect(caught(fn () => submitRequest($riley))->getMessage())->toBe('Simulated failure while writing history.')
        ->and(DB::table('service_requests')->count())->toBe(0)
        ->and(DB::table('history_entries')->count())->toBe(0);
})->group('f6', 'f7');

// T-034 | Should | M1 | R6.1, RC.5
test('T-034 with no failure, each command writes its change and its history together', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    // Positive control for the cases above: the same commands, nothing failing.
    $serviceRequest = submitRequest($riley);
    assignToMe($serviceRequest, $avery);
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $resolved = transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.');

    expect($resolved->state)->toBe(ServiceRequestState::Resolved)
        ->and(snapshot($serviceRequest)['history_count'])->toBe(4);
})->group('f6', 'f7');
