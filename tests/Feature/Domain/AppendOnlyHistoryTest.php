<?php

declare(strict_types=1);

use App\Enums\HistoryEvent;
use App\Models\HistoryEntry;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// T-106 | Must | M1 | R6.6
test('T-106 the history model is append-only: update() and delete() throw', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    // Positive control: the actions append entries.
    $serviceRequest = submitRequest($riley);
    assignToMe($serviceRequest, $avery, note: 'Picking this up.');
    expect($serviceRequest->history()->count())->toBe(2);

    $entry = $serviceRequest->history()->where('event', HistoryEvent::AssigneeChanged)->firstOrFail();
    $before = DB::table('history_entries')->orderBy('id')->get()->all();

    $update = caught(fn () => $entry->update(['note' => 'A rewritten note.']));
    $delete = caught(fn () => HistoryEntry::query()->findOrFail($entry->id)->delete());

    expect($update)->toBeInstanceOf(LogicException::class)
        ->and($update->getMessage())->toBe('History entries are append-only.')
        ->and($delete)->toBeInstanceOf(LogicException::class)
        ->and($delete->getMessage())->toBe('History entries are append-only.')
        ->and(DB::table('history_entries')->orderBy('id')->get()->all())->toEqual($before);
})->group('f6');

// T-107 | Should | M1 | R6.6, R8.3
test('T-107 SQLite triggers refuse raw UPDATE and DELETE on history_entries', function () {
    $riley = User::factory()->requester()->create();
    $serviceRequest = submitRequest($riley);

    $triggers = DB::table('sqlite_master')->where('type', 'trigger')->where('tbl_name', 'history_entries')->orderBy('name')->pluck('name')->all();

    expect($triggers)->toBe(['history_entries_block_delete', 'history_entries_block_update']);

    // Positive control: the triggers let appends through, even raw ones. (Real
    // entries come only from the actions; this row exists only to show that.)
    DB::table('history_entries')->insert([
        'service_request_id' => $serviceRequest->id,
        'event' => 'state_changed',
        'actor_id' => $riley->id,
        'actor_role' => 'requester',
        'from_state' => 'new',
        'to_state' => 'in_progress',
        'created_at' => now(),
    ]);
    $before = DB::table('history_entries')->orderBy('id')->get()->all();

    expect($before)->toHaveCount(2);

    // The query builder goes around the model's guard; the database refuses instead.
    $update = caught(fn () => DB::table('history_entries')->where('service_request_id', $serviceRequest->id)->update(['note' => 'A rewritten note.']));
    $delete = caught(fn () => DB::table('history_entries')->where('service_request_id', $serviceRequest->id)->delete());

    expect($update)->toBeInstanceOf(QueryException::class)
        ->and($update->getMessage())->toContain('history_entries is append-only')
        ->and($delete)->toBeInstanceOf(QueryException::class)
        ->and($delete->getMessage())->toContain('history_entries is append-only')
        ->and(DB::table('history_entries')->orderBy('id')->get()->all())->toEqual($before);
})->group('f6', 'f8');
