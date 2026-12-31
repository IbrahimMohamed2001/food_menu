<?php

namespace App\Observers;

use App\Enums\AuditArea;
use App\Models\AuditSetting;
use App\Support\AuditLog;

class AuditSettingObserver
{
    public function __construct(private AuditLog $auditLog) {}

    public function updated(AuditSetting $setting): void
    {
        $this->auditLog->recordChanges(AuditArea::Settings, $setting, [
            'retention_months' => fn (int $old, int $new): string => "Changed how long the audit log is kept from {$old} to {$new} months",
        ]);
    }
}
