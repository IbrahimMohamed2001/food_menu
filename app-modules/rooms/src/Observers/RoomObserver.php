<?php

namespace Modules\Rooms\Observers;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use Modules\Rooms\Models\Room;

/**
 * Records changes to rooms in the audit log (M15). PairDevice and RevokeDevice record the tablets.
 */
class RoomObserver
{
    public function __construct(private AuditLog $auditLog) {}

    public function created(Room $room): void
    {
        $this->auditLog->record(AuditArea::Rooms, "Added room {$room->room_number}");
    }

    public function updated(Room $room): void
    {
        $this->auditLog->recordChanges(AuditArea::Rooms, $room, [
            'room_number' => fn (string $old, string $new): string => "Changed the number of room {$old} to {$new}",
            'floor' => fn (string|int|null $old, string|int|null $new): string => sprintf('Changed the floor of room %s from %s to %s', $room->room_number, $old ?? 'none', $new ?? 'none'),
            'is_active' => fn (bool $old, bool $new): string => $new ? "Activated room {$room->room_number}" : "Deactivated room {$room->room_number}",
        ]);
    }

    public function deleted(Room $room): void
    {
        $this->auditLog->record(AuditArea::Rooms, "Deleted room {$room->room_number}");
    }
}
