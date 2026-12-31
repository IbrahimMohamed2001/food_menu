<?php

namespace Modules\Menu\Observers;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use App\Support\Money;
use Modules\Menu\Models\MenuItem;

/**
 * Records changes to menu items in the audit log (M15).
 */
class MenuItemObserver
{
    public function __construct(private AuditLog $auditLog) {}

    public function created(MenuItem $item): void
    {
        $this->auditLog->record(AuditArea::Menu, sprintf('Added the item %s at %s', $item->name, Money::format($item->price)));
    }

    public function updated(MenuItem $item): void
    {
        $this->auditLog->recordChanges(AuditArea::Menu, $item, [
            'name' => fn (string $old, string $new): string => "Renamed the item {$old} to {$new}",
            'price' => fn (int $old, int $new): string => sprintf('Changed the price of %s from %s to %s', $item->name, Money::format($old), Money::format($new)),
            'is_available' => fn (bool $old, bool $new): string => $new ? "Marked {$item->name} available" : "Marked {$item->name} sold out",
            'preparation_minutes' => fn (?int $old, ?int $new): string => sprintf('Changed the preparation time of %s from %s to %s', $item->name, $this->minutes($old), $this->minutes($new)),
            'description' => fn (): string => "Changed the description of {$item->name}",
            'image' => fn (?string $old, ?string $new): string => $new === null ? "Removed the photo of {$item->name}" : "Changed the photo of {$item->name}",
        ]);
    }

    /**
     * Runs for both archiving and deleting for good.
     */
    public function deleted(MenuItem $item): void
    {
        $this->auditLog->record(AuditArea::Menu, $item->isForceDeleting()
            ? "Deleted the item {$item->name} for good"
            : "Archived the item {$item->name}");
    }

    public function restored(MenuItem $item): void
    {
        $this->auditLog->record(AuditArea::Menu, "Restored the item {$item->name}");
    }

    private function minutes(?int $minutes): string
    {
        return $minutes === null ? 'none' : "{$minutes} min";
    }
}
