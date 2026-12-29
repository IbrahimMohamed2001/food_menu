<?php

namespace Modules\Ordering\Filament\Settings;

use App\Filament\Settings\SettingsSection;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Illuminate\Support\Facades\Gate;
use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * When staff are reminded of an order that stays too long in one status (M12). Each account
 * switches its own reminders on or off under My preferences.
 */
class OrderRemindersSection extends SettingsSection
{
    private const array FIELDS = [
        'default_preparation_minutes',
        'preparation_grace_minutes',
        'confirmed_reminder_minutes',
        'ready_reminder_minutes',
        'out_for_delivery_reminder_minutes',
        'reminder_repeat_minutes',
    ];

    public static function canView(User $user): bool
    {
        return Gate::forUser($user)->allows('manage-settings');
    }

    public static function getSort(): int
    {
        return 25;
    }

    public static function getHeading(): string
    {
        return 'Order reminders';
    }

    protected function getDescription(): string
    {
        return 'For the whole hotel. Staff are reminded of an order that stays too long in one status, and the Orders list marks it Late.';
    }

    protected function getFields(): array
    {
        return [
            Grid::make(2)->schema([
                $this->minutesInput('default_preparation_minutes')
                    ->label('Usual preparation time')
                    ->helperText('For menu items without a preparation time of their own. A change applies to new orders.'),
                $this->minutesInput('preparation_grace_minutes')
                    ->label('Preparing: remind after the expected time plus')
                    ->minValue(0)
                    ->helperText('The expected time is the longest preparation time among the order\'s items.'),
                $this->minutesInput('confirmed_reminder_minutes')
                    ->label('Confirmed: remind after')
                    ->helperText('Choose a longer time if staff skip Preparing, so orders stay Confirmed while they are cooked.'),
                $this->minutesInput('ready_reminder_minutes')
                    ->label('Ready: remind after'),
                $this->minutesInput('out_for_delivery_reminder_minutes')
                    ->label('Out for delivery: remind after'),
                $this->minutesInput('reminder_repeat_minutes')
                    ->label('Repeat the sound every')
                    ->maxValue(60)
                    ->helperText('Until the order\'s status changes. A new order that nobody confirms sounds again just as often.'),
            ]),
        ];
    }

    protected function getCurrentValues(): array
    {
        return FoodOrderingSetting::current()->only(self::FIELDS);
    }

    protected function saveValues(array $values): void
    {
        FoodOrderingSetting::current()->update($values);
    }

    private function minutesInput(string $name): TextInput
    {
        return TextInput::make($name)
            ->integer()
            ->required()
            ->minValue(1)
            ->maxValue(240)
            ->suffix('min');
    }
}
