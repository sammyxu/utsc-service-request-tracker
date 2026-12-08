<?php

declare(strict_types=1);

namespace App\Database;

use Illuminate\Database\SQLiteConnection as BaseSQLiteConnection;
use PDOException;
use Throwable;

/**
 * SQLite with transaction_mode IMMEDIATE on every PHP version (03 Domain and
 * Data Design, Concurrency Handling).
 *
 * Laravel honours transaction_mode only on PHP 8.4 or later. On PHP 8.3 it
 * starts a deferred transaction, which takes the write lock only at its first
 * write. In WAL mode, a transaction that has already read cannot wait for that
 * lock: once another writer has committed, SQLite refuses it at once with
 * "database is locked", whatever busy_timeout says, and a lost race becomes a
 * 500 instead of the 409 the compare-and-swap would give.
 *
 * So on PHP 8.3 a transaction starts with a write that changes nothing. Its
 * first statement then takes the write lock, waiting up to busy_timeout like
 * BEGIN IMMEDIATE, and every read after it sees the latest committed data.
 * The write goes straight to PDO, so it fires no query events and is never
 * logged.
 */
final class SQLiteConnection extends BaseSQLiteConnection
{
    protected function executeBeginTransactionStatement(): void
    {
        parent::executeBeginTransactionStatement();

        if (! $this->needsWriteLockAtBegin()) {
            return;
        }

        $table = $this->getQueryGrammar()->wrapTable($this->migrationsTable());

        try {
            $this->getPdo()->exec("UPDATE {$table} SET \"id\" = \"id\" WHERE 0");
        } catch (PDOException $exception) {
            // Before the first migration there is no table to write to: keep the
            // deferred transaction, as Laravel would on PHP 8.3.
            if (str_contains($exception->getMessage(), 'no such table')) {
                return;
            }

            $this->rollBackPdo();

            throw $exception;
        }
    }

    /**
     * PHP 8.4 or later already began with BEGIN IMMEDIATE, and an in-memory
     * database has a single connection, so nothing can race it.
     */
    private function needsWriteLockAtBegin(): bool
    {
        return PHP_VERSION_ID < 80400
            && strtoupper((string) $this->getConfig('transaction_mode')) === 'IMMEDIATE'
            && $this->getDatabaseName() !== ':memory:';
    }

    private function migrationsTable(): string
    {
        $table = config('database.migrations.table', 'migrations');

        return is_string($table) ? $table : 'migrations';
    }

    /**
     * The lock was not taken: end the transaction PDO began, so Laravel, whose
     * transaction count is still 0, and PDO agree again.
     */
    private function rollBackPdo(): void
    {
        try {
            $this->getPdo()->rollBack();
        } catch (Throwable) {
            // Already ended: nothing to undo.
        }
    }
}
