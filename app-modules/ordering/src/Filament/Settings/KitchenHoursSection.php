<?php

namespace Modules\Ordering\Filament\Settings;

use App\Filament\Forms\WeeklyHoursEditor;
use App\Filament\Settings\SettingsSection;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\KitchenHour;

/**
 * When guests can order at all (M14), and what they read outside those hours. The Pause ordering
 * switch on the Orders screen still works on top, for closures nobody planned.
 */
class KitchenHoursSection extends SettingsSection
{
    public static function canView(User $user): bool
    {
        return Gate::forUser($user)->allows('manage-settings');
    }

    public static function getSort(): int
    {
        return 21;
    }

    public static function getHeading(): string
    {
        return 'Kitchen hours';
    }

    protected function getDescription(): string
    {
        return 'For the whole hotel. Outside these hours the tablets show the menu but refuse orders. Orders already placed are not affected.';
    }

    protected function getFields(): array
    {
        return [
            WeeklyHoursEditor::make('hours'),
            TextInput::make('kitchen_closed_message')
                ->label('Message for guests while the kitchen is closed')
                ->placeholder('The kitchen opens at 7 AM')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => $get('hours.mode') === WeeklyHoursEditor::SET_HOURS),
        ];
    }

    protected function getCurrentValues(): array
    {
        return [
            'hours' => WeeklyHoursEditor::toState(KitchenHour::weeklyHours()),
            'kitchen_closed_message' => FoodOrderingSetting::current()->kitchen_closed_message,
        ];
    }

    protected function saveValues(array $values): void
    {
        DB::transaction(function () use ($values): void {
            KitchenHour::replaceWith(WeeklyHoursEditor::toHours($values['hours']));

            // The message is hidden, and kept as it was, while the kitchen is open all day.
            if (array_key_exists('kitchen_closed_message', $values)) {
                FoodOrderingSetting::current()->update(['kitchen_closed_message' => $values['kitchen_closed_message']]);
            }
        });
    }
}
