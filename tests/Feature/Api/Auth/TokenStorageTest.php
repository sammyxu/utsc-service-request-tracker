<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;

// T-075 | Could | M3 | R7.12
// A token is issued the way TokenController issues one. The database keeps only
// the SHA-256 lookup digest of its secret (A-20): neither the plaintext token nor
// its secret appears in any column of any table.
test('T-075 tokens are stored as digests and the plaintext never appears in the database', function () {
    $avery = User::factory()->agent()->create();

    $plainText = $avery->createToken('api-client', ['*'], now()->addMinutes(480))->plainTextToken;
    [$id, $secret] = explode('|', $plainText, 2);

    $stored = DB::table('personal_access_tokens')->where('id', (int) $id)->value('token');

    expect($secret)->toStartWith('srt_')
        ->and($stored)->toBe(hash('sha256', $secret))
        ->and($stored)->toMatch('/^[0-9a-f]{64}$/');

    $tables = array_map(
        fn (object $table): string => $table->name,
        DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"),
    );

    expect($tables)->toContain('personal_access_tokens');

    foreach ($tables as $table) {
        foreach (DB::table($table)->get() as $row) {
            foreach ((array) $row as $column => $value) {
                expect(str_contains((string) $value, $secret))->toBeFalse("{$table}.{$column} holds the token's secret.");
            }
        }
    }
})->group('f7');
