<?php

namespace Modules\Ordering\Filament\Settings;

use App\Filament\Settings\SettingsSection;
use App\Models\User;
use App\Support\Money;
use App\Support\Percentage;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Illuminate\Support\Facades\Gate;
use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * What the hotel charges besides the menu prices (M13): a service charge, tax and a delivery fee.
 */
class ChargesSection extends SettingsSection
{
    private const int MAX_DELIVERY_FEE = 100_000_000;

    public static function canView(User $user): bool
    {
        return Gate::forUser($user)->allows('manage-settings');
    }

    public static function getSort(): int
    {
        return 22;
    }

    public static function getHeading(): string
    {
        return 'Charges';
    }

    protected function getDescription(): string
    {
        return 'For the whole hotel. A change applies to new orders, and earlier orders keep their totals.';
    }

    protected function getFields(): array
    {
        return [
            Grid::make(3)->schema([
                $this->percentageInput('service_charge_rate')
                    ->label('Service charge'),
                $this->percentageInput('tax_rate')
                    ->label('Tax (VAT)'),
                TextInput::make('delivery_fee')
                    ->label('Delivery fee')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->maxValue((float) Money::toDecimal(self::MAX_DELIVERY_FEE))
                    ->step(1 / Money::factor())
                    ->prefix(Money::currency())
                    ->formatStateUsing(fn (mixed $state): string => Money::toDecimal((int) $state))
                    ->dehydrateStateUsing(fn (mixed $state): int => Money::toMinor($state))
                    ->helperText('Once per order.'),
            ]),
            Toggle::make('prices_include_tax')
                ->label('Menu prices include tax')
                ->helperText('On: the guest pays the menu price, and the order says how much of it is tax. Off: tax is added to the total.'),
            Toggle::make('is_service_charge_taxed')
                ->label('Charge tax on the service charge'),
            Toggle::make('is_delivery_fee_taxed')
                ->label('Charge tax on the delivery fee'),
        ];
    }

    protected function getCurrentValues(): array
    {
        return FoodOrderingSetting::current()->only([
            'service_charge_rate',
            'tax_rate',
            'delivery_fee',
            'prices_include_tax',
            'is_service_charge_taxed',
            'is_delivery_fee_taxed',
        ]);
    }

    protected function saveValues(array $values): void
    {
        FoodOrderingSetting::current()->update($values);
    }

    private function percentageInput(string $name): TextInput
    {
        return TextInput::make($name)
            ->required()
            ->numeric()
            ->rule('decimal:0,2')
            ->minValue(0)
            ->maxValue(100)
            ->step(0.01)
            ->suffix('%')
            ->formatStateUsing(fn (mixed $state): string => Percentage::toDecimal((int) $state))
            ->dehydrateStateUsing(fn (mixed $state): int => Percentage::toBasisPoints($state));
    }
}
