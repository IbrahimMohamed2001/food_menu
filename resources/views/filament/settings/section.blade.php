{{-- One section of the Settings page, with its own Save button (App\Filament\Settings\SettingsSection). --}}
<div>
    {{ $this->form }}

    <x-filament-actions::modals />

    {{-- Asks before the page is left while this section has unsaved changes. --}}
    @script
        <script>
            setUpFilamentUnsavedDataChangesAlert({ $wire })
        </script>
    @endscript
</div>
