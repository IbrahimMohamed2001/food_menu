<?php

namespace Modules\Ordering\Support;

use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;

/**
 * Orders as a CSV file for accounting (M15), one row each, oldest first. Amounts are plain numbers
 * with a dot, and times are on the hotel's clock.
 */
final class OrdersCsv
{
    private const array HEADINGS = [
        'Order', 'Placed', 'Room', 'Status', 'Items', 'Subtotal', 'Service charge', 'Delivery fee', 'Tax',
        'Tax included in prices', 'Total', 'Currency', 'Delivered', 'Reason',
    ];

    /**
     * @param  Builder<Order>  $orders
     * @param  resource  $stream
     */
    public function write(Builder $orders, $stream): void
    {
        // Excel reads the file as UTF-8, and so Arabic names correctly, only with this mark in front.
        fwrite($stream, "\u{FEFF}");

        $this->writeRow($stream, self::HEADINGS);

        $orders
            ->with(['room', 'items', 'deliveredStatusHistory'])
            ->lazyById(500)
            ->each(fn (Order $order) => $this->writeRow($stream, $this->row($order)));
    }

    /**
     * @return list<string|int|null>
     */
    private function row(Order $order): array
    {
        return [
            $order->id,
            $this->time($order->created_at),
            $this->text($order->room->room_number),
            $order->status->getLabel(),
            $this->text($order->items
                ->map(fn (OrderItem $item): string => "{$item->quantity} × {$item->name_snapshot}")
                ->implode('; ')),
            Money::toDecimal($order->subtotal, $order->currency),
            Money::toDecimal($order->service_charge, $order->currency),
            Money::toDecimal($order->delivery_fee, $order->currency),
            Money::toDecimal($order->tax_amount, $order->currency),
            $order->prices_include_tax ? 'Yes' : 'No',
            Money::toDecimal($order->total, $order->currency),
            $order->currency,
            $this->time($order->deliveredStatusHistory?->created_at),
            $this->text($order->status_reason),
        ];
    }

    private function time(?CarbonInterface $time): ?string
    {
        return $time?->copy()->setTimezone(config('app.display_timezone'))->format('Y-m-d H:i');
    }

    /**
     * A spreadsheet runs text that starts with one of these characters as a formula. The apostrophe
     * in front makes it plain text.
     */
    private function text(?string $text): ?string
    {
        return $text !== null && preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'{$text}" : $text;
    }

    /**
     * @param  resource  $stream
     * @param  list<string|int|null>  $row
     */
    private function writeRow($stream, array $row): void
    {
        fputcsv($stream, $row, escape: '');
    }
}
