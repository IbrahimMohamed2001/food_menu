<?php

namespace Modules\Ordering\Filament\Resources\Orders\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Modules\Ordering\Actions\ResumeOrdering;
use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * Orders screen action that lets tablets place orders again.
 */
class ResumeOrderingAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'resume_ordering';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Resume ordering')
            ->icon(Heroicon::OutlinedPlayCircle)
            ->color('success')
            ->authorize('pause-ordering')
            ->visible(fn (): bool => ! FoodOrderingSetting::current()->is_enabled)
            ->requiresConfirmation()
            ->modalHeading('Resume ordering')
            ->modalDescription('Tablets can place orders again.')
            ->modalSubmitActionLabel('Resume ordering')
            ->action(function (ResumeOrdering $resumeOrdering): void {
                $resumeOrdering->execute();

                Notification::make()->title('Ordering resumed')->success()->send();
            });
    }
}
