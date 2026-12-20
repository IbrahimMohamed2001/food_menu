<?php

namespace App\Actions\Backups;

use App\Support\Backups\Backup;
use App\Support\Backups\BackupRepository;
use App\Support\Backups\PostgresDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * Replaces the database and the uploaded images with a backup's copy.
 *
 * Only `php artisan app:restore-backup` calls this, on the server, while the application is
 * stopped: the admin panel cannot safely replace its own database while it runs. The backups
 * themselves are on their own disk and stay as they are.
 */
class RestoreBackup
{
    public function __construct(
        private readonly BackupRepository $backups,
        private readonly PostgresDatabase $database,
    ) {}

    public function handle(Backup $backup): void
    {
        if (! $backup->hasSucceeded()) {
            throw new InvalidArgumentException("Backup [{$backup->id}] did not succeed, so there is nothing to restore.");
        }

        $workingDirectory = $this->backups->path("restore-{$backup->id}");
        File::ensureDirectoryExists($workingDirectory);

        try {
            $this->extract($backup, $workingDirectory);

            // The database goes first: if it fails, nothing has changed. The images follow.
            $this->database->restoreFrom("{$workingDirectory}/database.dump", $workingDirectory);
            $this->replaceImages("{$workingDirectory}/images");
        } finally {
            File::deleteDirectory($workingDirectory);
        }

        // Cached values, such as the menu's, describe the data from before the restore.
        Cache::flush();
    }

    private function extract(Backup $backup, string $workingDirectory): void
    {
        $archive = new ZipArchive;

        if ($archive->open($this->backups->archivePath($backup), ZipArchive::RDONLY) !== true) {
            throw new RuntimeException("The archive of backup [{$backup->id}] could not be opened.");
        }

        try {
            if ($archive->locateName('database.dump') === false || ! $archive->extractTo($workingDirectory)) {
                throw new RuntimeException("The archive of backup [{$backup->id}] could not be read.");
            }
        } finally {
            $archive->close();
        }
    }

    /**
     * Hidden files on the public disk, such as the repository's `.gitignore`, are kept.
     */
    private function replaceImages(string $restoredImagesDirectory): void
    {
        $publicRoot = Storage::disk('public')->path('');

        foreach (File::directories($publicRoot) as $directory) {
            File::deleteDirectory($directory);
        }

        foreach (File::files($publicRoot) as $file) {
            File::delete($file->getPathname());
        }

        if (File::isDirectory($restoredImagesDirectory)) {
            File::copyDirectory($restoredImagesDirectory, $publicRoot);
        }
    }
}
