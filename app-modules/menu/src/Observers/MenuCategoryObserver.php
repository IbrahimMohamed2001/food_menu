<?php

namespace Modules\Menu\Observers;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use Modules\Menu\Models\MenuCategory;

/**
 * Records changes to categories in the audit log (M15). MenuCategory::replaceHours() records the
 * serving hours, which are rows of their own.
 */
class MenuCategoryObserver
{
    public function __construct(private AuditLog $auditLog) {}

    public function created(MenuCategory $category): void
    {
        $this->auditLog->record(AuditArea::Menu, "Added the category {$category->name}");
    }

    public function updated(MenuCategory $category): void
    {
        $this->auditLog->recordChanges(AuditArea::Menu, $category, [
            'name' => fn (string $old, string $new): string => "Renamed the category {$old} to {$new}",
            'is_active' => fn (bool $old, bool $new): string => $new ? "Activated the category {$category->name}" : "Deactivated the category {$category->name}",
            'description' => fn (): string => "Changed the description of the category {$category->name}",
            'image' => fn (?string $old, ?string $new): string => $new === null
                ? "Removed the photo of the category {$category->name}"
                : "Changed the photo of the category {$category->name}",
        ]);
    }

    public function deleted(MenuCategory $category): void
    {
        $this->auditLog->record(AuditArea::Menu, "Deleted the category {$category->name}");
    }
}
