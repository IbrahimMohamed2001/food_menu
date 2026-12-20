<?php

namespace App\Actions\Backups;

use App\Enums\BackupTrigger;
use App\Exceptions\BackupAlreadyRunningException;
use App\Support\Backups\Backup;
use App\Support\Backups\BackupRepository;
use App\Support\Backups\DiskSpace;
use App\Support\Backups\PostgresDatabase;
use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Takes a backup of the database and the uploaded images, and keeps it on the server.
 *
 * The backup is one zip file holding `database.dump` (pg_dump's custom format), the images under
 * `images/` and `backup.json`. Both are already compressed, so the zip only stores them. An attempt
 * that fails is still recorded, with the reason, and the failure is reported to the log.
 */
class CreateBackup
{
    /**
     * Longer than any backup of a hotel takes, so a crashed backup cannot block the next one for long.
     */
    private const LOCK_SECONDS = 3600;

    public function __construct(
        private readonly BackupRepository $backups,
        private readonly PostgresDatabase $database,
        private readonly DiskSpace $diskSpace,
    ) {}

    /**
     * @throws BackupAlreadyRunningException
     */
    public function handle(BackupTrigger $trigger): Backup
    {
        $lock = Cache::lock('backups.create', self::LOCK_SECONDS);

        if (! $lock->get()) {
            throw new BackupAlreadyRunningException;
        }

        try {
            return $this->createBackup($this->backups->start($trigger));
        } finally {
            $lock->release();
        }
    }

    private function createBackup(Backup $backup): Backup
    {
        $dumpPath = $this->backups->path("{$backup->id}.dump");
        $partialArchivePath = $this->backups->path("{$backup->id}.zip.partial");

        try {
            $reasonTheDiskIsTooFull = $this->reasonTheDiskIsTooFull();

            if ($reasonTheDiskIsTooFull !== null) {
                return $this->backups->save($backup->failed($reasonTheDiskIsTooFull));
            }

            $this->database->dumpTo($dumpPath);
            $this->writeArchive($partialArchivePath, $dumpPath, $backup);
            File::move($partialArchivePath, $this->backups->archivePath($backup));
        } catch (Throwable $exception) {
            report($exception);

            return $this->backups->save($backup->failed($exception instanceof ProcessFailedException
                ? 'The database could not be copied. The server log has the details.'
                : 'The backup could not be written. The server log has the details.'));
        } finally {
            File::delete([$dumpPath, $partialArchivePath]);
        }

        return $this->backups->save($backup->succeeded(File::size($this->backups->archivePath($backup))));
    }

    /**
     * A full disk stops the database from saving orders, so a backup must leave a fixed amount free,
     * whatever the disk's size. The database's size on disk is larger than its compressed dump,
     * which keeps the estimate safe.
     */
    private function reasonTheDiskIsTooFull(): ?string
    {
        $directory = $this->backups->path('');

        if ($this->diskSpace->totalBytes($directory) <= 0) {
            return null;
        }

        $neededBytes = ($this->database->sizeInBytes() ?? 0) + $this->imagesSizeInBytes();
        $minimumFreeBytes = config('backups.minimum_free_gigabytes') * DiskSpace::BYTES_PER_GIGABYTE;

        if ($this->diskSpace->freeBytes($directory) - $neededBytes >= $minimumFreeBytes) {
            return null;
        }

        return sprintf(
            'Skipped because the disk is too full: the backup needs about %s, and %d GB must stay free for new orders. Delete old backups to make room.',
            Number::fileSize($neededBytes, precision: 1),
            config('backups.minimum_free_gigabytes'),
        );
    }

    private function writeArchive(string $path, string $dumpPath, Backup $backup): void
    {
        $archive = new ZipArchive;

        if ($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("The backup archive [{$path}] could not be created.");
        }

        $archive->addFromString('backup.json', json_encode($backup->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $this->addStoredFile($archive, $dumpPath, 'database.dump');

        foreach ($this->imageFiles() as $file) {
            $this->addStoredFile($archive, Storage::disk('public')->path($file), "images/{$file}");
        }

        if (! $archive->close()) {
            throw new RuntimeException("The backup archive [{$path}] could not be written.");
        }
    }

    private function addStoredFile(ZipArchive $archive, string $path, string $name): void
    {
        $archive->addFile($path, $name);
        $archive->setCompressionName($name, ZipArchive::CM_STORE);
    }

    /**
     * The files on the public disk: menu item and category photos. Hidden files, such as the
     * repository's `.gitignore`, are not hotel data.
     *
     * @return list<string>
     */
    private function imageFiles(): array
    {
        return array_values(array_filter(
            Storage::disk('public')->allFiles(),
            fn (string $file): bool => ! str_starts_with(basename($file), '.'),
        ));
    }

    private function imagesSizeInBytes(): int
    {
        return array_sum(array_map(fn (string $file): int => Storage::disk('public')->size($file), $this->imageFiles()));
    }
}
