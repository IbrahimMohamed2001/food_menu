<?php

namespace App\Console\Commands;

use App\Actions\Backups\CreateBackup;
use App\Enums\BackupTrigger;
use App\Exceptions\BackupAlreadyRunningException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Number;

#[Signature('app:backup {--trigger=manual : What takes the backup: nightly, update or manual}')]
#[Description('Back up the database and the uploaded images to the backups disk')]
class CreateBackupCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(CreateBackup $createBackup): int
    {
        $trigger = BackupTrigger::tryFrom((string) $this->option('trigger'));

        if ($trigger === null) {
            $this->components->error('The trigger must be nightly, update or manual.');

            return self::INVALID;
        }

        try {
            $backup = $createBackup->handle($trigger);
        } catch (BackupAlreadyRunningException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        if (! $backup->hasSucceeded()) {
            $this->components->error("Backup [{$backup->id}] failed. {$backup->failureReason}");

            return self::FAILURE;
        }

        $this->components->info(sprintf('Backup [%s] created (%s).', $backup->id, Number::fileSize($backup->sizeInBytes ?? 0, precision: 1)));

        return self::SUCCESS;
    }
}
