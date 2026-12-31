<?php

namespace Modules\Hotel\Observers;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use Modules\Hotel\Models\HotelProfile;

/**
 * Records changes to the hotel's name and logo in the audit log (M15).
 */
class HotelProfileObserver
{
    public function __construct(private AuditLog $auditLog) {}

    public function updated(HotelProfile $profile): void
    {
        $this->auditLog->recordChanges(AuditArea::Settings, $profile, [
            'name' => fn (string $old, string $new): string => "Changed the hotel's name from {$old} to {$new}",
            'logo' => fn (?string $old, ?string $new): string => $new === null ? "Removed the hotel's logo" : "Changed the hotel's logo",
        ]);
    }
}
