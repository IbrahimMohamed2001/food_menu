<?php

namespace Modules\Ordering\Filament\Resources\Orders\Actions;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Modules\Ordering\Actions\ChangeOrderStatus;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Exceptions\InvalidStatusTransitionException;
use Modules\Ordering\Models\Order;

/**
 * Builds one Filament action per status an order can move to. Each action is only offered
 * while the workflow allows that change from the order's current status (PLAN.md §5.6).
 */
final class OrderStatusActions
{
    /**
     * Actions for every status staff can move an order to, in workflow order.
     *
     * @return list<Action>
     */
    public static function all(): array
    {
        $targetStatuses = array_filter(
            OrderStatus::cases(),
            fn (OrderStatus $status): bool => $status !== OrderStatus::Pending,
        );

        return array_values(array_map(self::forStatus(...), $targetStatuses));
    }

    public static function forStatus(OrderStatus $status): Action
    {
        [$name, $label, $icon, $color] = match ($status) {
            OrderStatus::Confirmed => ['confirm', 'Confirm', Heroicon::OutlinedCheck, 'success'],
            OrderStatus::Preparing => ['start_preparing', 'Start preparing', Heroicon::OutlinedFire, 'info'],
            OrderStatus::Ready => ['mark_ready', 'Mark ready', Heroicon::OutlinedBellAlert, 'info'],
            OrderStatus::OutForDelivery => ['send_out', 'Out for delivery', Heroicon::OutlinedTruck, 'info'],
            OrderStatus::Delivered => ['mark_delivered', 'Mark delivered', Heroicon::OutlinedCheckBadge, 'success'],
            OrderStatus::Rejected => ['reject', 'Reject', Heroicon::OutlinedNoSymbol, 'danger'],
            OrderStatus::Cancelled => ['cancel_order', 'Cancel order', Heroicon::OutlinedXCircle, 'danger'],
            OrderStatus::Pending => throw new InvalidArgumentException('Orders never move back to pending.'),
        };

        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->authorize('changeStatus')
            ->visible(fn (Order $record): bool => $record->status->canTransitionTo($status))
            ->modalHeading(fn (Order $record): string => "Order #{$record->id} · Room {$record->room->room_number}")
            ->modalDescription($status->requiresReason()
                ? "The status changes to {$status->getLabel()}. The guest sees your reason on the tablet."
                : "The status changes to {$status->getLabel()}.")
            ->modalSubmitActionLabel($label)
            ->schema([
                Textarea::make('reason')
                    ->label($status->requiresReason() ? 'Reason for the guest' : 'Staff note')
                    ->helperText($status->requiresReason() ? null : 'Optional. Guests never see this note.')
                    ->required($status->requiresReason())
                    ->maxLength(255)
                    ->rows(2),
            ])
            ->action(function (Order $record, array $data, ChangeOrderStatus $changeOrderStatus) use ($status): void {
                /** @var User $staffMember */
                $staffMember = Auth::user();

                try {
                    $changeOrderStatus->execute($record, $status, $staffMember, $data['reason'] ?? null);
                } catch (InvalidStatusTransitionException) {
                    // Another staff member changed the order after this page loaded.
                    $record->refresh();

                    Notification::make()
                        ->title('Status not changed')
                        ->body("Someone else updated order #{$record->id} first. It is now {$record->status->getLabel()}.")
                        ->danger()
                        ->send();

                    return;
                }

                $record->refresh();

                Notification::make()
                    ->title("Order #{$record->id} is now {$status->getLabel()}")
                    ->success()
                    ->send();
            });
    }
}
