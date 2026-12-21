<?php

namespace App\Support\Backups;

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Models\BackupSetting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Number;

/**
 * Finds the backup problems administrators are warned about: a nightly backup that failed or did
 * not run, and a disk that is filling up.
 */
class BackupHealth
{
    /**
     * A nightly backup counts as missing only this long after its time, so one that is still
     * running, or ran a little late, is not reported.
     */
    private const NIGHTLY_GRACE_MINUTES = 60;

    public function __construct(
        private readonly BackupRepository $backups,
        private readonly DiskSpace $diskSpace,
    ) {}

    /**
     * @return list<BackupWarning>
     */
    public function warnings(): array
    {
        $settings = BackupSetting::current();

        return array_values(array_filter([
            $this->nightlyBackupWarning($settings),
            $this->diskWarning($settings),
        ]));
    }

    private function nightlyBackupWarning(BackupSetting $settings): ?BackupWarning
    {
        $scheduledAt = $this->lastScheduledNightlyBackup($settings->nightly_time);

        // A backup due at the new time before an administrator chose it was never scheduled.
        if ($settings->nightly_time_changed_at?->gt($scheduledAt)) {
            return null;
        }

        $latestNightlyBackup = $this->backups->latest(BackupTrigger::Nightly);

        // The scheduler can start a few seconds before or after the minute.
        if ($latestNightlyBackup?->startedAt->gte($scheduledAt->subMinutes(5))) {
            if ($latestNightlyBackup->status !== BackupStatus::Failed) {
                return null;
            }

            return new BackupWarning(
                key: "nightly-failed:{$latestNightlyBackup->id}",
                title: 'The nightly backup failed',
                body: (string) $latestNightlyBackup->failureReason,
            );
        }

        // Every installation takes its first backup when it is installed. One installed after the
        // last scheduled time has not missed it.
        if (! $this->backups->oldest()?->startedAt->lte($scheduledAt)) {
            return null;
        }

        return new BackupWarning(
            key: "nightly-missing:{$scheduledAt->toDateString()}",
            title: 'The nightly backup did not run',
            body: sprintf(
                'No backup was taken at %s. Check that the server was on at that time, and that the installation\'s scheduler is running.',
                $settings->nightly_time,
            ),
        );
    }

    /**
     * A disk is nearly full when both levels that administrators set are reached: a large disk that
     * is 80% full still has room for many backups, and a small one with 10 GB free may already be
     * 80% full.
     */
    private function diskWarning(BackupSetting $settings): ?BackupWarning
    {
        $directory = $this->backups->path('');
        $usedPercent = $this->diskSpace->usedPercent($directory);
        $freeBytes = $this->diskSpace->freeBytes($directory);

        if ($usedPercent === null
            || $usedPercent < $settings->disk_warning_percent
            || $freeBytes >= $settings->disk_warning_free_gigabytes * DiskSpace::BYTES_PER_GIGABYTE) {
            return null;
        }

        return new BackupWarning(
            key: 'disk-full',
            title: sprintf('The server\'s disk is %d%% full', floor($usedPercent)),
            body: sprintf(
                'Only %s is free. Delete old backups to free space. A backup is skipped when it would leave less than %d GB free.',
                Number::fileSize($freeBytes, precision: 1),
                config('backups.minimum_free_gigabytes'),
            ),
        );
    }

    /**
     * Get the most recent time the nightly backup was due, at least the grace period ago.
     */
    private function lastScheduledNightlyBackup(string $nightlyTime): CarbonImmutable
    {
        [$hour, $minute] = array_map('intval', explode(':', $nightlyTime));

        $now = CarbonImmutable::now(config('app.display_timezone'));
        $today = $now->setTime($hour, $minute);

        return $now->gte($today->addMinutes(self::NIGHTLY_GRACE_MINUTES)) ? $today : $today->subDay();
    }
}
