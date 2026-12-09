<?php

namespace Modules\Ordering\Filament\Resources\Orders\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Modules\Ordering\Actions\PauseOrdering;
use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * Orders screen action that stops tablets from placing new orders, with an optional message for guests.
 */
class PauseOrderingAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'pause_ordering';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Pause ordering')
            ->icon(Heroicon::OutlinedPauseCircle)
            ->color('danger')
            ->authorize('pause-ordering')
            ->visible(fn (): bool => FoodOrderingSetting::current()->is_enabled)
            ->modalHeading('Pause ordering')
            ->modalDescription('Tablets refuse new orders until ordering is resumed. Orders already placed are not affected.')
            ->modalSubmitActionLabel('Pause ordering')
            // The last message is offered again, so a nightly pause takes one click.
            ->fillForm(fn (): array => ['paused_message' => FoodOrderingSetting::current()->paused_message])
            ->schema([
                TextInput::make('paused_message')
                    ->label('Message for guests')
                    ->placeholder('Kitchen closed until 7 AM')
                    ->maxLength(255),
            ])
            ->action(function (array $data, PauseOrdering $pauseOrdering): void {
                $pauseOrdering->execute($data['paused_message'] ?? null);

                Notification::make()->title('Ordering paused')->success()->send();
            });
    }
}
