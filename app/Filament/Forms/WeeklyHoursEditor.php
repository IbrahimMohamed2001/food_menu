<?php

namespace App\Filament\Forms;

use App\Support\WeeklyHours;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\GridDirection;

/**
 * Edits weekly hours (M14): all day, or a list of time slots. The category form and the Kitchen
 * hours section both use it.
 *
 * Its state is one array under its name. Fill it with toState(), and turn the submitted state back
 * into hours with toHours().
 */
final class WeeklyHoursEditor
{
    public const string ALL_DAY = 'all_day';

    public const string SET_HOURS = 'set_hours';

    private const array BLANK_SLOT = ['every_day' => true, 'days' => [], 'opens_at' => null, 'closes_at' => null];

    public static function make(string $name): Group
    {
        return Group::make([
            ToggleButtons::make('mode')
                ->label('Hours')
                ->options([self::ALL_DAY => 'All day', self::SET_HOURS => 'Set hours'])
                ->default(self::ALL_DAY)
                ->required()
                ->grouped()
                ->live(),
            Repeater::make('slots')
                ->label('Time slots')
                ->helperText(sprintf('On the hotel\'s clock (%s).', config('app.display_timezone')))
                ->visible(fn (Get $get): bool => $get('mode') === self::SET_HOURS)
                ->schema([
                    Toggle::make('every_day')
                        ->label('Every day')
                        ->default(true)
                        ->live()
                        ->columnSpanFull(),
                    CheckboxList::make('days')
                        ->hiddenLabel()
                        ->validationAttribute('days')
                        ->options([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'])
                        ->columns(['default' => 2, 'sm' => 4])
                        ->gridDirection(GridDirection::Row)
                        ->visible(fn (Get $get): bool => ! $get('every_day'))
                        ->required()
                        ->columnSpanFull(),
                    self::timePicker('opens_at')
                        ->label('Opens at'),
                    self::timePicker('closes_at')
                        ->label('Closes at')
                        ->different('opens_at')
                        ->validationMessages(['different' => 'The closing time must differ from the opening time.'])
                        ->helperText(fn (Get $get): ?string => self::closesTheNextDay($get('opens_at'), $get('closes_at')) ? 'On the next day.' : null),
                ])
                ->columns(2)
                ->defaultItems(1)
                ->minItems(1)
                ->maxItems(20)
                // Labelled, so a slot has a header even without its delete button. Filament styles the
                // header only when it first draws the slot, so one that appears later looks broken.
                ->itemLabel('Time slot')
                ->itemNumbers()
                // The last slot stays: All day is the way to have no hours.
                ->deletable(fn (Repeater $component): bool => count($component->getRawState() ?? []) > 1)
                ->reorderable(false)
                ->addActionLabel('Add a time slot'),
        ])->statePath($name);
    }

    /**
     * The editor's state for these hours. All day starts with a blank slot, ready for Set hours.
     *
     * @return array{mode: string, slots: list<array<string, mixed>>}
     */
    public static function toState(WeeklyHours $hours): array
    {
        if ($hours->isAllDay()) {
            return ['mode' => self::ALL_DAY, 'slots' => [self::BLANK_SLOT]];
        }

        return [
            'mode' => self::SET_HOURS,
            'slots' => array_map(
                fn (array $slot): array => ['every_day' => $slot['days'] === WeeklyHours::EVERY_DAY, ...$slot],
                $hours->slots,
            ),
        ];
    }

    /**
     * @param  array{mode: string, slots?: array<array{every_day: bool, days?: array<int|string>, opens_at: string, closes_at: string}>}  $state  the validated state
     */
    public static function toHours(array $state): WeeklyHours
    {
        if ($state['mode'] === self::ALL_DAY) {
            return new WeeklyHours([]);
        }

        return new WeeklyHours(array_map(fn (array $slot): array => [
            'days' => $slot['every_day'] ? WeeklyHours::EVERY_DAY : $slot['days'],
            'opens_at' => $slot['opens_at'],
            'closes_at' => $slot['closes_at'],
        ], $state['slots']));
    }

    private static function timePicker(string $name): TimePicker
    {
        return TimePicker::make($name)
            ->seconds(false)
            // The time is kept as typed, on the hotel's clock, rather than converted to UTC.
            ->timezone(config('app.timezone'))
            ->required()
            ->live(onBlur: true);
    }

    private static function closesTheNextDay(?string $opensAt, ?string $closesAt): bool
    {
        return filled($opensAt) && filled($closesAt) && WeeklyHours::crossesMidnight($opensAt, $closesAt);
    }
}
