<?php

use App\Enums\BackupTrigger;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

it('takes a manual backup and reports it', function () {
    Storage::fake('backups');
    Storage::fake('public');
    fakePgDump();
    fakeDisk(totalBytes: gigabytes(100), freeBytes: gigabytes(50));
    $this->travelTo('2026-12-20 09:30:00');

    $this->artisan('app:backup')
        ->expectsOutputToContain('Backup [20261220-093000-manual] created')
        ->assertSuccessful();

    Storage::disk('backups')->assertExists('20261220-093000-manual.zip');
});

it('records the trigger it is given', function () {
    Storage::fake('backups');
    Storage::fake('public');
    fakePgDump();
    fakeDisk(totalBytes: gigabytes(100), freeBytes: gigabytes(50));
    $this->travelTo('2026-12-20 01:00:00');

    $this->artisan('app:backup', ['--trigger' => 'update'])->assertSuccessful();

    Storage::disk('backups')->assertExists('20261220-010000-update.zip');
});

it('fails with the reason when the backup fails', function () {
    Storage::fake('backups');
    Storage::fake('public');
    Process::fake();
    fakeDisk(totalBytes: 1000, freeBytes: 10);

    $this->artisan('app:backup')
        ->expectsOutputToContain('Skipped because the disk is too full')
        ->assertFailed();
});

it('rejects an unknown trigger', function () {
    Storage::fake('backups');

    $this->artisan('app:backup', ['--trigger' => 'weekly'])
        ->expectsOutputToContain('The trigger must be nightly, update or manual.')
        ->assertExitCode(2);

    expect(Storage::disk('backups')->allFiles())->toBeEmpty();
});

it('runs the nightly backup at 03:00 in the hotel time zone', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains($event->command, 'app:backup'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->command)->toContain("--trigger='".BackupTrigger::Nightly->value."'")
        ->and($events->first()->expression)->toBe('0 3 * * *')
        ->and($events->first()->timezone)->toBe(config('app.display_timezone'));
});
