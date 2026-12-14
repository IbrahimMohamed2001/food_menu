<?php

namespace Modules\Rooms\Filament\Resources\Rooms\Actions;

use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Modules\Rooms\Actions\GeneratePairingCode;
use Modules\Rooms\Filament\Resources\Rooms\Pages\EditRoom;
use Modules\Rooms\Models\Room;

/**
 * Filament page action that generates a pairing code, then opens the dialog that shows it
 * (ShowPairingCodeAction) in its place.
 */
class GeneratePairingCodeAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'generate_pairing_code';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Pair tablet')
            ->icon('heroicon-o-device-tablet')
            ->color('primary')
            ->requiresConfirmation(false)
            ->action(function (Room $record, GeneratePairingCode $generatePairingCode, EditRoom $livewire): void {
                $pairingCode = $generatePairingCode->execute(
                    room: $record,
                    createdByUserId: Auth::id(),
                );

                $livewire->replaceMountedAction(ShowPairingCodeAction::getDefaultName(), [
                    'pairingCodeId' => $pairingCode->id,
                    'code' => GeneratePairingCode::formatCode($generatePairingCode->plainCode()),
                ]);
            });
    }
}
