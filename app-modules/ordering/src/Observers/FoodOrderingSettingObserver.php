<?php

namespace Modules\Ordering\Observers;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use App\Support\Money;
use App\Support\Percentage;
use Closure;
use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * Records changes to the charges, the reminder times and the closed message in the audit log (M15).
 * PauseOrdering and ResumeOrdering record the pause switch, and KitchenHour::replaceWith() the hours.
 */
class FoodOrderingSettingObserver
{
    public function __construct(private AuditLog $auditLog) {}

    public function updated(FoodOrderingSetting $setting): void
    {
        $this->auditLog->recordChanges(AuditArea::Settings, $setting, [
            'service_charge_rate' => $this->rate('service charge'),
            'tax_rate' => $this->rate('tax (VAT)'),
            'delivery_fee' => fn (int $old, int $new): string => sprintf('Changed the delivery fee from %s to %s', Money::format($old), Money::format($new)),
            'prices_include_tax' => $this->switch('Menu prices include tax'),
            'is_service_charge_taxed' => $this->switch('Charge tax on the service charge'),
            'is_delivery_fee_taxed' => $this->switch('Charge tax on the delivery fee'),
            'default_preparation_minutes' => $this->minutes('usual preparation time'),
            'preparation_grace_minutes' => $this->minutes('reminder for Preparing orders, after the expected time,'),
            'confirmed_reminder_minutes' => $this->minutes('reminder for Confirmed orders'),
            'ready_reminder_minutes' => $this->minutes('reminder for Ready orders'),
            'out_for_delivery_reminder_minutes' => $this->minutes('reminder for Out for delivery orders'),
            'reminder_repeat_minutes' => $this->minutes('time between repeated reminders'),
            'kitchen_closed_message' => fn (?string $old, ?string $new): string => blank($new)
                ? 'Removed the message for guests while the kitchen is closed'
                : "Changed the message for guests while the kitchen is closed to “{$new}”",
        ]);
    }

    /**
     * @return Closure(int, int): string
     */
    private function rate(string $name): Closure
    {
        return fn (int $old, int $new): string => sprintf('Changed the %s from %s to %s', $name, Percentage::format($old), Percentage::format($new));
    }

    /**
     * @return Closure(int, int): string
     */
    private function minutes(string $name): Closure
    {
        return fn (int $old, int $new): string => "Changed the {$name} from {$old} to {$new} min";
    }

    /**
     * @return Closure(bool, bool): string
     */
    private function switch(string $label): Closure
    {
        return fn (bool $old, bool $new): string => sprintf('Switched %s “%s”', $new ? 'on' : 'off', $label);
    }
}
