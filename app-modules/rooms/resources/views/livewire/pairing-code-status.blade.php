{{--
    The admin panel has no custom theme, so Tailwind classes written here would not be compiled.
    The layout uses Filament's own components and a few inline styles instead.
--}}
<div @if ($state === 'waiting') wire:poll.3s @endif style="display: grid; gap: 1.25rem;">
    @if ($state === 'waiting')
        <div style="display: grid; gap: 0.5rem; justify-items: center; text-align: center;">
            <p style="font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 2.25rem; font-weight: 700; letter-spacing: 0.15em; line-height: 1.2;">
                {{ $code }}
            </p>

            <p style="font-size: 0.875rem; color: var(--gray-500);">
                Valid until {{ $pairingCode->expires_at->timezone($displayTimezone)->format('H:i') }}
            </p>

            <x-filament::button
                color="gray"
                size="sm"
                icon="heroicon-m-clipboard-document"
                x-on:click="window.navigator.clipboard.writeText(@js($code)); $tooltip(@js('Code copied'), { theme: $store.theme })"
            >
                Copy code
            </x-filament::button>
        </div>

        <ol style="display: grid; gap: 0.25rem; padding-inline-start: 1.25rem; list-style: decimal; font-size: 0.875rem;">
            <li>On the tablet, open the food menu app's pairing screen.</li>
            <li>Type the code. Lower-case letters work too, and the dash can be left out.</li>
        </ol>

        @if ($activeDevice !== null)
            <x-filament::callout color="warning" icon="heroicon-o-exclamation-triangle" heading="This room already has a tablet">
                <x-slot:description>
                    When a tablet uses this code, the current one{{ $activeDevice->name !== null ? ' (“'.$activeDevice->name.'”)' : '' }}, paired on {{ $activeDevice->paired_at->timezone($displayTimezone)->format('j M Y') }}, is disconnected.
                </x-slot:description>
            </x-filament::callout>
        @endif

        <div style="display: flex; gap: 0.5rem; align-items: center; justify-content: center; font-size: 0.875rem; color: var(--gray-500);">
            <x-filament::loading-indicator />
            Waiting for the tablet…
        </div>
    @elseif ($state === 'paired')
        <x-filament::callout color="success" icon="heroicon-o-check-circle" heading="Tablet paired">
            <x-slot:description>
                Room {{ $room->room_number }} is now connected to {{ $pairingCode->device?->name !== null ? '“'.$pairingCode->device->name.'”' : 'the new tablet' }}, paired at {{ $pairingCode->used_at->timezone($displayTimezone)->format('H:i') }}. You can close this dialog.
            </x-slot:description>
        </x-filament::callout>
    @elseif ($state === 'expired')
        <x-filament::callout
            color="danger"
            icon="heroicon-o-clock"
            heading="This code has expired"
            description="No tablet used it within 15 minutes. Close this dialog and choose Pair tablet again for a new code."
        />
    @else
        <x-filament::callout
            color="gray"
            icon="heroicon-o-arrow-path"
            heading="This code no longer works"
            description="A newer code was issued for this room. Close this dialog and use the newest code."
        />
    @endif
</div>
