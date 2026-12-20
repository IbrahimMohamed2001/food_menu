<?php

namespace App\Http\Controllers;

use App\Support\Backups\BackupRepository;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Downloads a backup from the Backups page (administrators only), so a copy can be kept away from
 * the server. The file is streamed from disk rather than through Livewire, which would load the
 * whole archive into memory.
 */
class DownloadBackupController
{
    public function __invoke(string $backup, BackupRepository $backups): BinaryFileResponse
    {
        Gate::authorize('manage-backups');

        $found = $backups->find($backup);

        abort_unless($found?->hasSucceeded() && File::exists($backups->archivePath($found)), 404);

        $downloadName = sprintf(
            '%s-backup-%s.zip',
            Str::slug(config('app.name')),
            $found->startedAt->setTimezone(config('app.display_timezone'))->format('Y-m-d-Hi'),
        );

        return response()->download($backups->archivePath($found), $downloadName);
    }
}
