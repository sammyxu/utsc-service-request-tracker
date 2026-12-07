<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The HistoryEntry model refuses updates and deletes, but the query builder
     * goes around model events, so on SQLite these triggers refuse them too. On
     * MySQL or PostgreSQL the application's database user gets only SELECT and
     * INSERT on history_entries instead (README, Security Notes). The SQL is
     * fixed text: no input ever reaches it.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TRIGGER history_entries_block_update BEFORE UPDATE ON history_entries
            BEGIN SELECT RAISE(ABORT, 'history_entries is append-only'); END
            SQL);

        DB::statement(<<<'SQL'
            CREATE TRIGGER history_entries_block_delete BEFORE DELETE ON history_entries
            BEGIN SELECT RAISE(ABORT, 'history_entries is append-only'); END
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::statement('DROP TRIGGER IF EXISTS history_entries_block_update');
        DB::statement('DROP TRIGGER IF EXISTS history_entries_block_delete');
    }
};
