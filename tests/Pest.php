<?php

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Models\AuditEntry;
use App\Support\Backups\Backup;
use App\Support\Backups\BackupRepository;
use App\Support\Backups\DiskSpace;
use App\Support\Backups\PostgresDatabase;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', '../app-modules/*/tests');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Put a finished backup on the backups disk, as CreateBackup leaves it: a manifest, plus an
 * archive when it succeeded. Fake the `backups` disk first.
 */
function storeBackup(BackupTrigger $trigger, string $startedAt, BackupStatus $status = BackupStatus::Succeeded, ?string $failureReason = null): Backup
{
    $startedAt = CarbonImmutable::parse($startedAt)->utc();

    $backup = app(BackupRepository::class)->save(new Backup(
        id: $startedAt->format('Ymd-His').'-'.$trigger->value,
        trigger: $trigger,
        status: $status,
        startedAt: $startedAt,
        finishedAt: $startedAt->addMinute(),
        sizeInBytes: $status === BackupStatus::Succeeded ? 2048 : null,
        failureReason: $failureReason,
    ));

    if ($status === BackupStatus::Succeeded) {
        Storage::disk('backups')->put($backup->archiveFileName(), 'archive contents');
    }

    return $backup;
}

/**
 * Stands in for pg_dump: writes the file it was asked to write.
 */
function fakePgDump(): void
{
    Process::fake([
        '*pg_dump*' => function (PendingProcess $process) {
            $file = collect($process->command)->first(fn (string $argument): bool => str_starts_with($argument, '--file='));
            file_put_contents(substr($file, strlen('--file=')), 'database dump');

            return Process::result();
        },
    ]);
}

/**
 * What the audit log says about a change: the entries recorded while it ran, oldest first.
 *
 * @return list<string>
 */
function auditTrailOf(Closure $change): array
{
    $lastId = (int) AuditEntry::query()->max('id');

    $change();

    return AuditEntry::query()->where('id', '>', $lastId)->oldest('id')->pluck('description')->all();
}

/**
 * A size in gigabytes of 1024 MB, as the panel shows sizes.
 */
function gigabytes(float $gigabytes): int
{
    return (int) round($gigabytes * 1024 ** 3);
}

/**
 * The server's disk, with fixed sizes so the free-space rule is predictable.
 */
function fakeDisk(int $totalBytes, int $freeBytes): void
{
    test()->partialMock(DiskSpace::class, function (MockInterface $mock) use ($totalBytes, $freeBytes) {
        $mock->shouldReceive('totalBytes')->andReturn($totalBytes);
        $mock->shouldReceive('freeBytes')->andReturn($freeBytes);
    });
}

/**
 * The database's size on disk differs between SQLite and PostgreSQL, so it is fixed.
 */
function fakeDatabaseSize(int $bytes): void
{
    test()->partialMock(PostgresDatabase::class, function (MockInterface $mock) use ($bytes) {
        $mock->shouldReceive('sizeInBytes')->andReturn($bytes);
    });
}
