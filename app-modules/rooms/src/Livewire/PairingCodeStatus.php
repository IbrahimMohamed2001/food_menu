<?php

namespace Modules\Rooms\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Rooms\Models\Room;

/**
 * The body of the pairing-code dialog on the Rooms screen.
 *
 * While the code waits to be used, the dialog re-renders every few seconds, so it switches to
 * "Tablet paired" as soon as a tablet uses the code, and to "expired" when the code runs out.
 * The code is looked up through the room, so the dialog never reports on another room's code.
 */
class PairingCodeStatus extends Component
{
    #[Locked]
    public Room $room;

    #[Locked]
    public int $pairingCodeId;

    /**
     * The plain code as XXXX-XXXX. Only its hash is stored, so the dialog keeps it for display.
     */
    #[Locked]
    public string $code;

    public function render(): View
    {
        $pairingCode = $this->room->pairingCodes()->with('device')->find($this->pairingCodeId);

        return view('rooms::livewire.pairing-code-status', [
            'pairingCode' => $pairingCode,
            'state' => match (true) {
                $pairingCode === null => 'replaced',
                $pairingCode->used_at !== null => 'paired',
                $pairingCode->expires_at->isPast() => 'expired',
                default => 'waiting',
            },
            'activeDevice' => $this->room->activeDevice,
            'displayTimezone' => config('app.display_timezone'),
        ]);
    }
}
