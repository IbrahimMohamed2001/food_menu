<?php

namespace App\Console\Commands;

use App\Actions\Backups\RestoreBackup;
use App\Support\Backups\Backup;
use App\Support\Backups\BackupRepository;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Number;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;

#[Signature('app:restore-backup {backup? : ID of the backup, such as 20261220-010000-nightly} {--force : Restore without asking for confirmation}')]
#[Description('Replace the database and the uploaded images with a backup. Stop the application first.')]
class RestoreBackupCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(BackupRepository $backups, RestoreBackup $restoreBackup): int
    {
        $successfulBackups = $backups->all()->filter(fn (Backup $backup): bool => $backup->hasSucceeded());

        if ($successfulBackups->isEmpty()) {
            $this->components->error('There is no backup to restore.');

            return self::FAILURE;
        }

        $id = $this->argument('backup') ?? select(
            label: 'Which backup should be restored?',
            options: $successfulBackups->mapWithKeys(fn (Backup $backup): array => [$backup->id => $this->describe($backup)])->all(),
            scroll: 10,
        );

        $backup = $successfulBackups->first(fn (Backup $backup): bool => $backup->id === $id);

        if ($backup === null) {
            $this->components->error("There is no successful backup [{$id}].");

            return self::FAILURE;
        }

        $confirmed = $this->option('force') || confirm(
            label: "Replace all current data with the backup from {$this->takenAt($backup)}?",
            default: false,
            hint: 'Orders, the menu, rooms, tablets, staff accounts and images taken after it are lost.',
        );

        if (! $confirmed) {
            $this->components->warn('Nothing was restored.');

            return self::FAILURE;
        }

        $restoreBackup->handle($backup);

        // A backup from an older version gets the tables that newer migrations add.
        $this->call('migrate', ['--force' => true]);

        $this->components->info("Backup [{$backup->id}] restored.");

        return self::SUCCESS;
    }

    private function describe(Backup $backup): string
    {
        return sprintf(
            '%s · %s · %s',
            $this->takenAt($backup),
            $backup->trigger->getLabel(),
            Number::fileSize($backup->sizeInBytes ?? 0, precision: 1),
        );
    }

    private function takenAt(Backup $backup): string
    {
        return $backup->startedAt->setTimezone(config('app.display_timezone'))->format('j M Y H:i');
    }
}
