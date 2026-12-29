<?php

namespace Modules\Ordering\Filament\Resources\Orders\Schemas;

use App\Support\Money;
use App\Support\Percentage;
use Closure;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Modules\Ordering\Filament\Resources\Orders\Pages\ViewOrder;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderStatusHistory;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('room.room_number')
                            ->label('Room')
                            ->weight(FontWeight::Bold)
                            ->size(TextSize::Large),
                        TextEntry::make('status')
                            ->badge(),
                        TextEntry::make('created_at')
                            ->label('Placed')
                            ->dateTime()
                            ->sinceTooltip(),
                        TextEntry::make('status_reason')
                            ->label('Reason shown to the guest')
                            ->visible(fn (Order $record): bool => filled($record->status_reason))
                            ->columnSpanFull(),
                        TextEntry::make('notes')
                            ->label('Guest note')
                            ->placeholder('None')
                            ->columnSpanFull(),
                    ]),
                Section::make('Items')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Item'),
                                TableColumn::make('Quantity'),
                                TableColumn::make('Unit price'),
                                TableColumn::make('Line total'),
                                TableColumn::make('Note'),
                            ])
                            ->schema([
                                TextEntry::make('name_snapshot'),
                                TextEntry::make('quantity'),
                                TextEntry::make('unit_price_snapshot')
                                    ->formatStateUsing(fn (int $state, ViewOrder $livewire): string => Money::format($state, $livewire->getRecord()->currency)),
                                TextEntry::make('line_total')
                                    ->formatStateUsing(fn (int $state, ViewOrder $livewire): string => Money::format($state, $livewire->getRecord()->currency)),
                                TextEntry::make('notes')
                                    ->placeholder('—'),
                            ]),
                        self::amountEntry('subtotal', 'Subtotal')
                            ->visible(fn (Order $record): bool => $record->subtotal !== $record->total),
                        self::chargeEntry('service_charge', fn (Order $record): string => self::labelWithRate('Service charge', $record->service_charge_rate)),
                        self::chargeEntry('delivery_fee', 'Delivery fee'),
                        self::chargeEntry('tax_amount', fn (Order $record): string => self::labelWithRate('Tax', $record->tax_rate))
                            ->hidden(fn (Order $record): bool => $record->prices_include_tax),
                        self::amountEntry('total', 'Total')
                            ->weight(FontWeight::Bold),
                        // Below the total, because this tax is part of it and not added to it.
                        self::chargeEntry('tax_amount', fn (Order $record): string => self::labelWithRate('Includes VAT', $record->tax_rate))
                            ->key('included_tax_amount')
                            ->hidden(fn (Order $record): bool => ! $record->prices_include_tax),
                    ]),
                Section::make('Status history')
                    ->schema([
                        RepeatableEntry::make('statusHistories')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Time'),
                                TableColumn::make('Status'),
                                TableColumn::make('By'),
                                TableColumn::make('Reason'),
                            ])
                            ->schema([
                                TextEntry::make('created_at')
                                    ->dateTime(),
                                TextEntry::make('new_status')
                                    ->badge(),
                                TextEntry::make('changed_by')
                                    ->state(fn (OrderStatusHistory $record): string => match (true) {
                                        $record->old_status === null, $record->changed_by_device_id !== null => 'Room tablet',
                                        $record->changedByUser === null => 'Deleted staff account',
                                        default => $record->changedByUser->name,
                                    }),
                                TextEntry::make('note')
                                    ->placeholder('—'),
                            ]),
                    ]),
            ]);
    }

    /**
     * An order amount in the order's own currency.
     */
    private static function amountEntry(string $attribute, string|Closure $label): TextEntry
    {
        return TextEntry::make($attribute)
            ->label($label)
            ->inlineLabel()
            ->formatStateUsing(fn (int $state, Order $record): string => Money::format($state, $record->currency));
    }

    /**
     * A tax or fee amount. It only shows when charged.
     */
    private static function chargeEntry(string $attribute, string|Closure $label): TextEntry
    {
        return self::amountEntry($attribute, $label)
            ->visible(fn (Order $record): bool => $record->{$attribute} > 0);
    }

    /**
     * Such as "Service charge (12%)", with the rate the order was priced with.
     */
    private static function labelWithRate(string $label, int $basisPoints): string
    {
        return sprintf('%s (%s)', $label, Percentage::format($basisPoints));
    }
}
