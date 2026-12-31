<?php

namespace Modules\Menu\Observers;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use Modules\Menu\Models\MenuListing;

/**
 * Records in the audit log (M15) that an item was added to a category or taken out of it.
 */
class MenuListingObserver
{
    public function __construct(private AuditLog $auditLog) {}

    public function created(MenuListing $listing): void
    {
        $this->auditLog->record(AuditArea::Menu, "Added {$listing->itemName()} to the category {$listing->categoryName()}");
    }

    public function deleted(MenuListing $listing): void
    {
        $this->auditLog->record(AuditArea::Menu, "Removed {$listing->itemName()} from the category {$listing->categoryName()}");
    }
}
