<?php

namespace Modules\Rooms\Filament\Resources\Rooms\Actions;

use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Modules\Rooms\Models\Room;

/**
 * The dialog that shows a new pairing code and follows it until a tablet uses it.
 *
 * GeneratePairingCodeAction opens it with the code's id and plain text as arguments. It has
 * no button of its own: the page resolves it through its showPairingCodeAction() method.
 */
class ShowPairingCodeAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'showPairingCode';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->modalHeading(fn (Room $record): string => "Pair a tablet with room {$record->room_number}")
            ->modalContent(fn (Room $record, array $arguments): View => view('rooms::filament.pairing-code-modal', [
                'room' => $record,
                'pairingCodeId' => (int) ($arguments['pairingCodeId'] ?? 0),
                'code' => (string) ($arguments['code'] ?? ''),
            ]))
            ->modalWidth(Width::Medium)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Done');
    }
}
