<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Exceptions\AlreadyAssignedException;
use App\Exceptions\RequestInFinalStateException;
use App\Exceptions\StaleStateException;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Tests\Support\Invariants;

/*
| T-033 tests the conflict path deterministically, without parallel processes: a
| one-shot hook changes the row just before the action's compare-and-swap UPDATE
| runs, as a second agent's change would. The hook runs inside the action's
| transaction, so the rollback undoes its change too, and the snapshot taken
| beforehand must match afterwards: nothing at all is written.
|
| The last two cases arm the hook earlier, just before the action reloads the row,
| as if another change were saved while the command waited for the row (a lock
| wait, or a retry after "database is locked"). The command must be stamped with
| a time read after that change, never before it.
*/

/**
 * Runs $change once, on the same connection, just before the next UPDATE of service_requests.
 */
function beforeTheCompareAndSwap(Closure $change): void
{
    $armed = true;

    DB::beforeExecuting(function (string $query, array $bindings, Connection $connection) use (&$armed, $change): void {
        if ($armed && str_starts_with($query, 'update "service_requests"')) {
            $armed = false;
            $change($connection);
        }
    });
}

/**
 * Runs $change once, just before the next SELECT of service_requests: the action's reload.
 */
function beforeTheReload(Closure $change): void
{
    $armed = true;

    DB::beforeExecuting(function (string $query) use (&$armed, $change): void {
        if ($armed && str_starts_with($query, 'select * from "service_requests"')) {
            $armed = false;
            $change();
        }
    });
}

/**
 * The request's history in History order (created_at, then id), one "event created_at" line per entry.
 *
 * @return list<string>
 */
function historyTimes(ServiceRequest $serviceRequest): array
{
    return DB::table('history_entries')
        ->where('service_request_id', $serviceRequest->id)
        ->orderBy('created_at')
        ->orderBy('id')
        ->get()
        ->map(fn (object $entry): string => "{$entry->event} {$entry->created_at}")
        ->all();
}

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

// T-033 | Must | M1 | R5.6
test('T-033 a change that loses the compare-and-swap is refused as stale and writes nothing', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $serviceRequest = submitRequest($riley);
    assignToMe($serviceRequest, $avery);
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Avery puts it on hold in another tab just before this resolve reaches the row.
    beforeTheCompareAndSwap(fn (Connection $db) => $db->table('service_requests')
        ->where('id', $serviceRequest->id)
        ->update(['state' => 'on_hold']));

    $exception = caught(fn () => transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.'));

    expect($exception)->toBeInstanceOf(StaleStateException::class)
        ->and($exception->getMessage())->toBe("{$serviceRequest->number} changed while you were viewing it, so your change was not made. It is now On Hold. Check the latest details, then try again.")
        ->and($exception->status())->toBe(409)
        ->and($exception->errorCode()->value)->toBe('stale_state')
        ->and($exception->extensions())->toBe(['expected_state' => 'in_progress', 'current_state' => 'on_hold'])
        ->and(snapshot($serviceRequest))->toBe($before);

    // Positive control: with no competing change, the same resolve succeeds.
    expect(transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.')->state)
        ->toBe(ServiceRequestState::Resolved);
})->group('f4', 'f5');

// T-033 | Must | M1 | R5.6
test('T-033 an Assign to Me that loses the compare-and-swap is refused as already assigned and writes nothing', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Alex's Assign to Me reaches the row first (03 Assignment Rules, row 8).
    beforeTheCompareAndSwap(fn (Connection $db) => $db->table('service_requests')
        ->where('id', $serviceRequest->id)
        ->update(['assigned_agent_id' => $alex->id, 'assigned_at' => now(), 'updated_at' => now()]));

    $exception = caught(fn () => assignToMe($serviceRequest, $avery));

    expect($exception)->toBeInstanceOf(AlreadyAssignedException::class)
        ->and($exception->getMessage())->toBe("{$serviceRequest->number} is already assigned to Alex Agent. Take it over if you need to work on it.")
        ->and($exception->status())->toBe(409)
        ->and($exception->errorCode()->value)->toBe('already_assigned')
        ->and($exception->extensions())->toBe(['assigned_agent' => ['id' => $alex->id, 'name' => 'Alex Agent', 'role' => 'agent']])
        ->and(snapshot($serviceRequest))->toBe($before);

    // Positive control: with no competing change, Avery's Assign to Me succeeds.
    expect(assignToMe($serviceRequest, $avery)->assigned_agent_id)->toBe($avery->id);
})->group('f4', 'f5');

// T-033 | Must | M1 | R5.6
test('T-033 a Start Work claim that loses to another agent\'s Assign to Me is refused as stale and writes nothing', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Alex assigns it to himself just before Avery's Start Work claims it: still New.
    beforeTheCompareAndSwap(fn (Connection $db) => $db->table('service_requests')
        ->where('id', $serviceRequest->id)
        ->update(['assigned_agent_id' => $alex->id, 'assigned_at' => now(), 'updated_at' => now()]));

    $exception = caught(fn () => transition($serviceRequest, $avery, ServiceRequestState::InProgress));

    expect($exception)->toBeInstanceOf(StaleStateException::class)
        ->and($exception->getMessage())->toBe("{$serviceRequest->number} changed while you were viewing it, so your change was not made. It is now New. Check the latest details, then try again.")
        ->and($exception->extensions())->toBe(['expected_state' => 'new', 'current_state' => 'new'])
        ->and(snapshot($serviceRequest))->toBe($before);

    // Positive control: with no competing change, Avery's Start Work claims the request.
    expect(transition($serviceRequest, $avery, ServiceRequestState::InProgress)->assigned_agent_id)->toBe($avery->id);
})->group('f4', 'f5');

// T-033 | Must | M1 | R5.6
test('T-033 a Start Work claim that loses to another agent\'s Start Work is refused as stale and writes nothing', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Alex starts work just before Avery does: In Progress, assigned to Alex.
    beforeTheCompareAndSwap(fn (Connection $db) => $db->table('service_requests')
        ->where('id', $serviceRequest->id)
        ->update(['state' => 'in_progress', 'assigned_agent_id' => $alex->id, 'assigned_at' => now(), 'updated_at' => now()]));

    $exception = caught(fn () => transition($serviceRequest, $avery, ServiceRequestState::InProgress));

    expect($exception)->toBeInstanceOf(StaleStateException::class)
        ->and($exception->getMessage())->toBe("{$serviceRequest->number} changed while you were viewing it, so your change was not made. It is now In Progress. Check the latest details, then try again.")
        ->and($exception->extensions())->toBe(['expected_state' => 'new', 'current_state' => 'in_progress'])
        ->and(snapshot($serviceRequest))->toBe($before);

    // Positive control: with no competing change, Avery's Start Work claims the request.
    expect(transition($serviceRequest, $avery, ServiceRequestState::InProgress)->assigned_agent_id)->toBe($avery->id);
})->group('f4', 'f5');

// T-033 | Must | M1 | R5.6
test('T-033 a change that loses the compare-and-swap to a take-over is refused as stale and writes nothing', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
    $serviceRequest = submitRequest($riley);
    assignToMe($serviceRequest, $avery);
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Alex takes it over just before Avery's resolve reaches the row: still In Progress.
    beforeTheCompareAndSwap(fn (Connection $db) => $db->table('service_requests')
        ->where('id', $serviceRequest->id)
        ->update(['assigned_agent_id' => $alex->id, 'assigned_at' => now(), 'updated_at' => now()]));

    $exception = caught(fn () => transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.'));

    expect($exception)->toBeInstanceOf(StaleStateException::class)
        ->and($exception->getMessage())->toBe("{$serviceRequest->number} changed while you were viewing it, so your change was not made. It is now In Progress. Check the latest details, then try again.")
        ->and($exception->status())->toBe(409)
        ->and($exception->errorCode()->value)->toBe('stale_state')
        ->and($exception->extensions())->toBe(['expected_state' => 'in_progress', 'current_state' => 'in_progress'])
        ->and(snapshot($serviceRequest))->toBe($before);

    // Positive control: with no competing change, Avery's resolve succeeds.
    expect(transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.')->state)
        ->toBe(ServiceRequestState::Resolved);
})->group('f4', 'f5');

// T-033 | Must | M1 | R5.6
test('T-033 a take-over that loses the compare-and-swap to a close is refused as final and writes nothing', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
    $serviceRequest = submitRequest($riley);
    assignToMe($serviceRequest, $alex);
    transition($serviceRequest, $alex, ServiceRequestState::InProgress);
    transition($serviceRequest, $alex, ServiceRequestState::Resolved, 'Replaced the network card.');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    // Riley confirms the resolution just before Avery's take-over reaches the row
    // (03 Assignment Rules, row 8, when the reload shows a final state).
    beforeTheCompareAndSwap(fn (Connection $db) => $db->table('service_requests')
        ->where('id', $serviceRequest->id)
        ->update(['state' => 'closed', 'closed_at' => now(), 'updated_at' => now()]));

    $exception = caught(fn () => assignToMe($serviceRequest, $avery, takeOverFrom: $alex->id));

    expect($exception)->toBeInstanceOf(RequestInFinalStateException::class)
        ->and($exception->getMessage())->toBe("{$serviceRequest->number} is Closed, a final state, so its assignment cannot change.")
        ->and($exception->status())->toBe(409)
        ->and($exception->errorCode()->value)->toBe('request_in_final_state')
        ->and($exception->extensions())->toBe(['current_state' => 'closed'])
        ->and(snapshot($serviceRequest))->toBe($before);

    // Positive control: with no competing change, Avery's take-over succeeds.
    expect(assignToMe($serviceRequest, $avery, takeOverFrom: $alex->id)->assigned_agent_id)->toBe($avery->id);
})->group('f4', 'f5');

// T-033 | Must | M1 | R5.6
test('T-033 a take-over that reaches the row after another change is saved is stamped after that change', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
    $serviceRequest = submitRequest($riley);
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();

    // Alex chooses Take Over at 14:05:00. While it waits for the row, Avery's
    // Put on Hold is saved at 14:05:01, and the take-over is still allowed.
    beforeTheReload(function () use ($serviceRequest, $avery) {
        $this->travel(1)->seconds();
        transition(ServiceRequest::query()->findOrFail($serviceRequest->id), $avery, ServiceRequestState::OnHold, 'Waiting for a replacement part.');
    });

    $result = assignToMe($serviceRequest, $alex, takeOverFrom: $avery->id);

    expect($result->state)->toBe(ServiceRequestState::OnHold)
        ->and($result->assigned_agent_id)->toBe($alex->id)
        ->and(snapshot($serviceRequest)['updated_at'])->toBe('2026-12-01 14:05:01')
        ->and(historyTimes($serviceRequest))->toBe([
            'created 2026-12-01 14:00:00',
            'assignee_changed 2026-12-01 14:00:00',
            'state_changed 2026-12-01 14:00:00',
            'state_changed 2026-12-01 14:05:01',
            'assignee_changed 2026-12-01 14:05:01',
        ]);

    Invariants::assertHold($serviceRequest->id);
})->group('f4', 'f5');

// T-033 | Must | M1 | R5.6
test('T-033 a state change that reaches the row after another change is saved is stamped after that change', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
    $serviceRequest = submitRequest($riley);
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.');
    $this->travel(5)->minutes();

    // Riley chooses Confirm Resolution at 14:05:00. While it waits for the row, Alex's
    // Take Over is saved at 14:05:01, and the confirmation is still allowed.
    beforeTheReload(function () use ($serviceRequest, $avery, $alex) {
        $this->travel(1)->seconds();
        assignToMe(ServiceRequest::query()->findOrFail($serviceRequest->id), $alex, takeOverFrom: $avery->id);
    });

    $result = transition($serviceRequest, $riley, ServiceRequestState::Closed);

    expect($result->state)->toBe(ServiceRequestState::Closed)
        ->and($result->assigned_agent_id)->toBe($alex->id)
        ->and($result->closed_at?->toIso8601ZuluString())->toBe('2026-12-01T14:05:01Z')
        ->and(snapshot($serviceRequest)['updated_at'])->toBe('2026-12-01 14:05:01')
        ->and(historyTimes($serviceRequest))->toBe([
            'created 2026-12-01 14:00:00',
            'assignee_changed 2026-12-01 14:00:00',
            'state_changed 2026-12-01 14:00:00',
            'state_changed 2026-12-01 14:00:00',
            'assignee_changed 2026-12-01 14:05:01',
            'state_changed 2026-12-01 14:05:01',
        ]);

    Invariants::assertHold($serviceRequest->id);
})->group('f4', 'f5');

// T-033 | Must | M1 | R5.6
test('T-033 on a database file, a transaction takes the write lock when it begins, so a second one waits instead of racing', function () {
    // The suite's own database is in memory, with a single connection; two
    // connections to one file are what two PHP workers would be.
    $file = (string) tempnam(sys_get_temp_dir(), 'srt-lock-');
    $migrations = config('database.migrations.table', 'migrations');

    foreach (['lock_a', 'lock_b'] as $name) {
        config(["database.connections.{$name}" => [
            ...config('database.connections.sqlite'),
            'database' => $file,
            'busy_timeout' => 100,
        ]]);
    }

    try {
        $first = DB::connection('lock_a');
        $second = DB::connection('lock_b');
        $first->statement("CREATE TABLE \"{$migrations}\" (\"id\" INTEGER PRIMARY KEY)");

        $first->beginTransaction();

        // Deferred, the second would begin at once and could read data the first
        // is about to change; instead it waits for the lock (busy_timeout) and gives up.
        expect(fn () => $second->beginTransaction())->toThrow(PDOException::class, 'database is locked')
            ->and($second->transactionLevel())->toBe(0)
            ->and($second->getPdo()->inTransaction())->toBeFalse();

        $first->commit();

        // Positive control: once the first has committed, the second begins.
        $second->beginTransaction();
        expect($second->transactionLevel())->toBe(1);
        $second->rollBack();
    } finally {
        DB::purge('lock_a');
        DB::purge('lock_b');

        foreach (['', '-wal', '-shm'] as $suffix) {
            if (is_file($file.$suffix)) {
                unlink($file.$suffix);
            }
        }
    }
})->group('f4', 'f5');
