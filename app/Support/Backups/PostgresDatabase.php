<?php

namespace App\Support\Backups;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

/**
 * Copies the application's PostgreSQL database to a file and back, with PostgreSQL's own tools.
 * The installation package's image includes them, in the same major version as the server.
 */
class PostgresDatabase
{
    private const TIMEOUT_SECONDS = 1800;

    /**
     * Write the whole database to a file, in pg_dump's compressed custom format.
     *
     * The cache tables are copied empty. They only hold passing state, including the lock the backup
     * itself holds while it runs, which a restore would otherwise bring back and keep for an hour.
     */
    public function dumpTo(string $path): void
    {
        Process::timeout(self::TIMEOUT_SECONDS)
            ->env($this->connectionEnvironment())
            ->run([
                'pg_dump', '--format=custom', '--no-owner', '--no-privileges',
                '--exclude-table-data='.(config('cache.stores.database.table') ?? 'cache'),
                '--exclude-table-data='.(config('cache.stores.database.lock_table') ?? 'cache_locks'),
                "--file={$path}",
            ])
            ->throw();
    }

    /**
     * Replace the whole database with a dump.
     *
     * The dump is turned into SQL first, so a damaged dump fails before anything changes. The schema
     * is then emptied and the SQL loaded in one transaction, so a restore that fails half way leaves
     * the database as it was. Emptying the schema also removes tables that a newer version added.
     */
    public function restoreFrom(string $dumpPath, string $workingDirectory): void
    {
        $sqlPath = "{$workingDirectory}/database.sql";

        Process::timeout(self::TIMEOUT_SECONDS)
            ->run(['pg_restore', '--no-owner', '--no-privileges', "--file={$sqlPath}", $dumpPath])
            ->throw();

        Process::timeout(self::TIMEOUT_SECONDS)
            ->env($this->connectionEnvironment())
            ->run([
                'psql', '--no-psqlrc', '--quiet', '--set=ON_ERROR_STOP=1', '--single-transaction',
                '--command=DROP SCHEMA public CASCADE; CREATE SCHEMA public;',
                "--file={$sqlPath}",
            ])
            ->throw();
    }

    /**
     * Get the size of the database on disk, which is more than its compressed dump takes.
     * Null when the connection is not PostgreSQL, as in the test suite on SQLite.
     */
    public function sizeInBytes(): ?int
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return null;
        }

        return (int) DB::scalar('select pg_database_size(current_database())');
    }

    /**
     * The tools read the connection from libpq's variables, which keeps the password out of the
     * process list.
     *
     * @return array<string, string>
     */
    private function connectionEnvironment(): array
    {
        $connection = DB::connection()->getConfig();

        return array_map('strval', array_filter([
            'PGHOST' => $connection['host'] ?? null,
            'PGPORT' => $connection['port'] ?? null,
            'PGUSER' => $connection['username'] ?? null,
            'PGPASSWORD' => $connection['password'] ?? null,
            'PGDATABASE' => $connection['database'] ?? null,
        ], fn (mixed $value): bool => filled($value)));
    }
}
