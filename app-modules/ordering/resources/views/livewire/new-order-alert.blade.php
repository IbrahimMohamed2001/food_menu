{{--
    The sound for new orders and order reminders, made with the Web Audio API, so there is no audio file to serve.
    Browsers allow sound only once staff have clicked or typed on the page. Until then the sound is
    blocked and the Enable sound button shows. Any click or key press on the page also enables it.
    Chrome keeps it enabled on the pages staff open by clicking a link, but blocks it again after a
    reload or a typed address, until the next click.
    Accounts that switched off the sound, or both alerts that use it, never get the button (M11).
--}}
<div
    wire:poll.10s.keep-alive="checkForNewOrders"
    x-data="{
        audioContext: null,
        isBlocked: false,

        init() {
            const AudioContextClass = window.AudioContext ?? window.webkitAudioContext;

            if (! AudioContextClass) {
                return;
            }

            this.audioContext = new AudioContextClass();
            this.isBlocked = this.audioContext.state !== 'running';

            const enableOnInteraction = (event) => {
                if (! this.$refs.enableButton?.contains(event.target)) {
                    this.enableSound(false);
                }
            };

            document.addEventListener('pointerdown', enableOnInteraction, { capture: true });
            document.addEventListener('keydown', enableOnInteraction, { capture: true });
        },

        enableSound(playTestChime) {
            this.audioContext?.resume().then(() => {
                this.isBlocked = this.audioContext.state !== 'running';

                if (playTestChime && ! this.isBlocked) {
                    this.chime();
                }
            });
        },

        chime() {
            if (! this.audioContext || this.audioContext.state !== 'running') {
                this.isBlocked = this.audioContext !== null;

                return;
            }

            const startsAt = this.audioContext.currentTime;

            [[880, 0], [1320, 0.18]].forEach(([frequency, delay]) => {
                const oscillator = this.audioContext.createOscillator();
                const volume = this.audioContext.createGain();

                oscillator.type = 'sine';
                oscillator.frequency.value = frequency;
                volume.gain.setValueAtTime(0.0001, startsAt + delay);
                volume.gain.exponentialRampToValueAtTime(0.4, startsAt + delay + 0.02);
                volume.gain.exponentialRampToValueAtTime(0.0001, startsAt + delay + 0.4);
                oscillator.connect(volume).connect(this.audioContext.destination);
                oscillator.start(startsAt + delay);
                oscillator.stop(startsAt + delay + 0.45);
            });
        },
    }"
    x-on:new-order-arrived.window="chime()"
    x-on:order-reminder-due.window="chime()"
>
    @if ($hearsSound)
        <div x-show="isBlocked" x-cloak>
            <x-filament::button
                x-ref="enableButton"
                x-on:click="enableSound(true)"
                color="warning"
                size="sm"
                icon="heroicon-o-speaker-wave"
                tooltip="Plays a sound for new orders and order reminders"
            >
                Enable sound
            </x-filament::button>
        </div>
    @endif
</div>
