@livewire('rooms.pairing-code-status', [
    'room' => $room,
    'pairingCodeId' => $pairingCodeId,
    'code' => $code,
], key("pairing-code-{$pairingCodeId}"))
