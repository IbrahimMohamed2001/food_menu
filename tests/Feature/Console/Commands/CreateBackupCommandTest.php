<?php

use App\Enums\BackupTrigger;
use App\Models\BackupSetting;
use Carbon\CarbonImmutable;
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

it('runs the nightly backup at the time set in Settings, on the hotel\'s clock', function (string $hotelTime, bool $isDue) {
    config(['app.display_timezone' => 'Africa/Cairo']);
    BackupSetting::current()->update(['nightly_time' => '02:00']);
    $this->travelTo(CarbonImmutable::parse($hotelTime, 'Africa/Cairo'));
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains($event->command, 'app:backup'));

    $runsNow = $events->sole()->isDue(app()) && $events->sole()->filtersPass(app());

    expect($events->sole()->command)->toContain("--trigger='".BackupTrigger::Nightly->value."'")
        ->and($runsNow)->toBe($isDue);
})->with([
    'at 02:00' => ['2026-12-20 02:00:00', true],
    'late in the minute' => ['2026-12-20 02:00:59', true],
    'a minute later' => ['2026-12-20 02:01:00', false],
    'at the default 03:00' => ['2026-12-20 03:00:00', false],
    'at 02:00 UTC' => ['2026-12-20 04:00:00', false],
]);
