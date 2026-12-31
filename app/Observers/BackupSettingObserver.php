<?php

namespace App\Observers;

use App\Enums\AuditArea;
use App\Models\BackupSetting;
use App\Support\AuditLog;

class BackupSettingObserver
{
    public function __construct(private AuditLog $auditLog) {}

    public function updated(BackupSetting $setting): void
    {
        $this->auditLog->recordChanges(AuditArea::Settings, $setting, [
            'nightly_time' => fn (string $old, string $new): string => "Changed the time of the nightly backup from {$old} to {$new}",
            'disk_warning_percent' => fn (int $old, int $new): string => "Changed the disk warning from {$old}% to {$new}% full",
            'disk_warning_free_gigabytes' => fn (int $old, int $new): string => "Changed the disk warning from less than {$old} GB to less than {$new} GB free",
        ]);
    }
}
