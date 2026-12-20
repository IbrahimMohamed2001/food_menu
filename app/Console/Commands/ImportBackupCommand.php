<?php

namespace App\Console\Commands;

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Support\Backups\Backup;
use App\Support\Backups\BackupRepository;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;
use ZipArchive;

#[Signature('app:import-backup {file : Path of a backup downloaded from the Backups page}')]
#[Description('Add a downloaded backup to this server\'s backups, so it can be restored here')]
class ImportBackupCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(BackupRepository $backups): int
    {
        $path = (string) $this->argument('file');
        $backup = $this->readBackup($path, $backups);

        if ($backup === null) {
            $this->components->error("[{$path}] is not a backup downloaded from the Backups page.");

            return self::FAILURE;
        }

        if ($backups->find($backup->id) !== null) {
            $this->components->error("This server already has backup [{$backup->id}].");

            return self::FAILURE;
        }

        File::copy($path, $backups->archivePath($backup));
        $backups->save($backup->succeeded(File::size($backups->archivePath($backup))));

        $this->components->info("Backup [{$backup->id}] imported. Restore it with ./food-menu restore {$backup->id}");

        return self::SUCCESS;
    }

    /**
     * A backup's archive carries its own manifest, `backup.json`, next to the database dump.
     */
    private function readBackup(string $path, BackupRepository $backups): ?Backup
    {
        $archive = new ZipArchive;

        if (! File::isFile($path) || $archive->open($path, ZipArchive::RDONLY) !== true) {
            return null;
        }

        try {
            $manifest = json_decode((string) $archive->getFromName('backup.json'), true, flags: JSON_THROW_ON_ERROR);
            $hasDump = $archive->locateName('database.dump') !== false;
        } catch (Throwable) {
            return null;
        } finally {
            $archive->close();
        }

        if (! $hasDump || ! is_array($manifest) || ! is_string($manifest['id'] ?? null)) {
            return null;
        }

        $backup = new Backup(
            id: $manifest['id'],
            trigger: BackupTrigger::tryFrom((string) ($manifest['trigger'] ?? '')) ?? BackupTrigger::Manual,
            status: BackupStatus::Running,
            startedAt: CarbonImmutable::parse((string) ($manifest['started_at'] ?? 'now')),
            appVersion: $manifest['app_version'] ?? null,
        );

        // The ID becomes a file name, so it must be a real backup ID.
        return $backups->isValidId($backup->id) ? $backup : null;
    }
}
