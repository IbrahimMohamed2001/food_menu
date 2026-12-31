<?php

namespace Modules\Ordering\Filament\Resources\Orders\Pages;

use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Filament\Resources\Orders\Actions\ExportOrdersAction;
use Modules\Ordering\Filament\Resources\Orders\Actions\PauseOrderingAction;
use Modules\Ordering\Filament\Resources\Orders\Actions\ResumeOrderingAction;
use Modules\Ordering\Filament\Resources\Orders\OrderResource;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\KitchenHour;
use Modules\Ordering\Models\Order;

class ListOrders extends ListRecords
{
    /**
     * The tabs of the orders staff still work on. They list the oldest orders first, the order the kitchen works in.
     */
    private const array WORK_QUEUE_TABS = ['active', 'pending'];

    protected static string $resource = OrderResource::class;

    /**
     * Oldest first on the Active and Pending tabs, newest first on the history tabs.
     */
    public function table(Table $table): Table
    {
        return $table->defaultSort(
            'created_at',
            fn (): string => in_array($this->activeTab, self::WORK_QUEUE_TABS, true) ? 'asc' : 'desc',
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            ExportOrdersAction::make(),
            PauseOrderingAction::make(),
            ResumeOrderingAction::make(),
        ];
    }

    /**
     * Tells staff, above the list, that tablets are currently refusing orders, and why.
     */
    public function getSubheading(): ?string
    {
        $settings = FoodOrderingSetting::current();

        if (! $settings->is_enabled) {
            return filled($settings->paused_message)
                ? "Ordering is paused. Guests see: “{$settings->paused_message}”"
                : 'Ordering is paused. Tablets refuse new orders.';
        }

        if (! KitchenHour::weeklyHours()->isOpenNow()) {
            return filled($settings->kitchen_closed_message)
                ? "Outside the kitchen hours. Guests see: “{$settings->kitchen_closed_message}”"
                : 'Outside the kitchen hours. Tablets refuse new orders.';
        }

        return null;
    }

    public function getTabs(): array
    {
        return [
            'active' => $this->statusTab('Active', OrderStatus::active()),
            'pending' => $this->statusTab('Pending', [OrderStatus::Pending]),
            'delivered' => $this->statusTab('Delivered', [OrderStatus::Delivered]),
            'rejected_cancelled' => $this->statusTab('Rejected/Cancelled', [OrderStatus::Rejected, OrderStatus::Cancelled]),
            'all' => Tab::make('All')
                ->badge(fn (): int => Order::query()->count()),
        ];
    }

    public function getDefaultActiveTab(): string
    {
        return 'active';
    }

    /**
     * A tab showing the orders in the given statuses, with their count as its badge.
     *
     * @param  list<OrderStatus>  $statuses
     */
    private function statusTab(string $label, array $statuses): Tab
    {
        return Tab::make($label)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', $statuses))
            ->badge(fn (): int => Order::query()->whereIn('status', $statuses)->count())
            // Lets a status action still find an order that another staff member just moved out of this tab,
            // so ChangeOrderStatus can explain what happened instead of the click doing nothing.
            ->excludeQueryWhenResolvingRecord();
    }
}
