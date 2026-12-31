<?php

namespace Modules\Ordering\Actions;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * Lets tablets place orders again.
 *
 * The pause message is kept so the next pause can reuse it. Guests never see it
 * while ordering is enabled.
 */
final class ResumeOrdering
{
    public function __construct(private AuditLog $auditLog) {}

    public function execute(): FoodOrderingSetting
    {
        $settings = FoodOrderingSetting::current();

        $settings->update(['is_enabled' => true]);

        $this->auditLog->record(AuditArea::Ordering, 'Resumed ordering');

        return $settings;
    }
}
