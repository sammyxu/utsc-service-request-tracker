<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// T-168 | Must | M2 | R8.3, R8.1, RG.2
// migrate:rollback then migrate, inside the test's transaction: SQLite DDL is
// transactional, so RefreshDatabase still rolls everything back afterwards. Never
// migrate:fresh or db:wipe inside a test (06 Test Strategy, Gotchas).
test('T-168 migrations roll back and run again cleanly', function () {
    $tables = [
        'users', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
        'personal_access_tokens', 'service_requests', 'history_entries',
    ];
    $triggers = fn (): array => DB::table('sqlite_master')->where('type', 'trigger')->orderBy('name')->pluck('name')->all();

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("{$table} is missing before the rollback");
    }

    expect($triggers())->toBe(['history_entries_block_delete', 'history_entries_block_update'])
        ->and(Schema::hasTable('password_reset_tokens'))->toBeFalse();

    $this->artisan('migrate:rollback')->assertSuccessful();

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeFalse("{$table} survived the rollback");
    }

    expect($triggers())->toBe([])
        ->and(DB::table('migrations')->count())->toBe(0);

    $this->artisan('migrate')->assertSuccessful();

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("{$table} is missing after migrating again");
    }

    expect($triggers())->toBe(['history_entries_block_delete', 'history_entries_block_update'])
        ->and(Schema::getColumnListing('service_requests'))->toEqualCanonicalizing([
            'id', 'requester_id', 'assigned_agent_id', 'title', 'description', 'category', 'priority',
            'state', 'assigned_at', 'resolved_at', 'closed_at', 'created_at', 'updated_at',
        ]);

    // The rebuilt schema takes the whole demo data set.
    $this->seed(DatabaseSeeder::class);

    expect(DB::table('users')->count())->toBe(4)
        ->and(DB::table('service_requests')->count())->toBe(20)
        ->and(DB::table('history_entries')->count())->toBe(74);
})->group('f8');
