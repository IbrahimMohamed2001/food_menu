<?php

namespace Modules\Rooms\Actions;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use Illuminate\Support\Facades\DB;
use Modules\Rooms\Models\Device;

final class RevokeDevice
{
    public function __construct(private AuditLog $auditLog) {}

    public function execute(Device $device): void
    {
        // Revoking clears the room.
        $room = $device->room;

        DB::transaction(function () use ($device, $room): void {
            $device->revoke();

            $this->auditLog->record(AuditArea::Rooms, "Unpaired the tablet of room {$room?->room_number}");
        });
    }
}
