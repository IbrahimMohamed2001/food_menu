<?php

namespace Modules\Ordering\Filament\Resources\Orders\Pages;

use Filament\Resources\Pages\ViewRecord;
use Modules\Ordering\Filament\Resources\Orders\Actions\OrderStatusActions;
use Modules\Ordering\Filament\Resources\Orders\OrderResource;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return "Order #{$this->getRecord()->getKey()}";
    }

    protected function getHeaderActions(): array
    {
        return OrderStatusActions::all();
    }
}
