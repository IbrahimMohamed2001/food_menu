<?php

namespace Modules\Ordering\Filament\Resources\Orders\Actions;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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
 *
 * Steps forward change the status in one click. Mark delivered asks for confirmation, because it
 * ends the order, and reject and cancel ask for the reason the guest sees.
 */
final class OrderStatusActions
{
    /**
     * Actions for every status staff can move an order to, in workflow order: the buttons of the order page.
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

    /**
     * The actions of a row on the Orders list: a button for the order's usual next step, and beside it
     * a menu with the other statuses the workflow allows, such as skipping ahead, rejecting or cancelling.
     *
     * A status can be the next step of one order and a skip ahead for another, and Filament needs a
     * different name for each action of a table, so the skips ahead are named `skip_to_<status>`.
     *
     * @return list<Action|ActionGroup>
     */
    public static function forListRow(): array
    {
        $nextSteps = self::nextSteps();

        $nextStepButtons = array_map(
            fn (OrderStatus $status): Action => self::forStatus($status)
                ->visible(fn (Order $record): bool => $record->status->nextStep() === $status)
                ->button(),
            $nextSteps,
        );

        $otherStatusActions = array_map(
            fn (OrderStatus $status): Action => self::forStatus($status)
                ->when(in_array($status, $nextSteps, true), fn (Action $action): Action => $action->name("skip_to_{$status->value}"))
                ->visible(fn (Order $record): bool => $record->status->canTransitionTo($status) && $record->status->nextStep() !== $status),
            self::otherStatuses(),
        );

        return [
            ...$nextStepButtons,
            ActionGroup::make($otherStatusActions)
                ->label('Other statuses')
                ->tooltip('Other statuses'),
        ];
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

        $action = Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->authorize('changeStatus')
            ->visible(fn (Order $record): bool => $record->status->canTransitionTo($status))
            ->action(function (Order $record, array $data, ChangeOrderStatus $changeOrderStatus) use ($status): void {
                self::changeStatus($record, $status, $data['reason'] ?? null, $changeOrderStatus);
            });

        if (! $status->isFinal()) {
            return $action;
        }

        $action
            ->modalHeading(fn (Order $record): string => "Order #{$record->id} · Room {$record->room->room_number}")
            ->modalSubmitActionLabel($label);

        if (! $status->requiresReason()) {
            return $action
                ->requiresConfirmation()
                ->modalIcon($icon)
                ->modalIconColor($color)
                ->modalDescription("The status changes to {$status->getLabel()}, which ends the order.");
        }

        return $action
            ->modalDescription("The status changes to {$status->getLabel()}. The guest sees your reason on the tablet.")
            ->schema([
                Textarea::make('reason')
                    ->label('Reason for the guest')
                    ->required()
                    ->maxLength(255)
                    ->rows(2),
            ]);
    }

    /**
     * The statuses that can be an order's usual next step, in workflow order.
     *
     * @return list<OrderStatus>
     */
    private static function nextSteps(): array
    {
        return array_values(array_filter(array_map(
            fn (OrderStatus $status): ?OrderStatus => $status->nextStep(),
            OrderStatus::cases(),
        )));
    }

    /**
     * The statuses the workflow allows from at least one status where they are not the next step,
     * in workflow order: the entries of the menu beside the next-step button.
     *
     * @return list<OrderStatus>
     */
    private static function otherStatuses(): array
    {
        return array_values(array_filter(
            OrderStatus::cases(),
            fn (OrderStatus $target): bool => array_any(
                OrderStatus::cases(),
                fn (OrderStatus $from): bool => $from->canTransitionTo($target) && $from->nextStep() !== $target,
            ),
        ));
    }

    private static function changeStatus(Order $order, OrderStatus $status, ?string $reason, ChangeOrderStatus $changeOrderStatus): void
    {
        /** @var User $staffMember */
        $staffMember = Auth::user();

        try {
            $changeOrderStatus->execute($order, $status, $staffMember, $reason);
        } catch (InvalidStatusTransitionException) {
            // Another staff member changed the order after this page loaded.
            $order->refresh();

            Notification::make()
                ->title('Status not changed')
                ->body("Someone else updated order #{$order->id} first. It is now {$order->status->getLabel()}.")
                ->danger()
                ->send();

            return;
        }

        $order->refresh();

        Notification::make()
            ->title("Order #{$order->id} is now {$status->getLabel()}")
            ->success()
            ->send();
    }
}
