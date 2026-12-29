<?php

use App\Support\WeeklyHours;
use Carbon\CarbonImmutable;

beforeEach(function () {
    config(['app.display_timezone' => 'Africa/Cairo']);
});

it('is open from the opening time until just before the closing time, on the days of the slot', function (string $localTime, bool $isOpen) {
    $breakfast = new WeeklyHours([
        ['days' => [7, 1, 2, 3, 4], 'opens_at' => '06:30', 'closes_at' => '10:30'],
        ['days' => [5, 6], 'opens_at' => '07:00', 'closes_at' => '11:30'],
    ]);

    $this->travelTo(CarbonImmutable::parse($localTime, 'Africa/Cairo'));

    expect($breakfast->isOpenNow())->toBe($isOpen);
})->with([
    'Monday, a minute early' => ['2026-11-23 06:29', false],
    'Monday, as it opens' => ['2026-11-23 06:30', true],
    'Monday, the last minute' => ['2026-11-23 10:29:59', true],
    'Monday, as it closes' => ['2026-11-23 10:30', false],
    'Friday, before the later opening' => ['2026-11-27 06:45', false],
    'Friday, after the weekday closing' => ['2026-11-27 11:00', true],
]);

it('keeps a slot that crosses midnight open until its closing time on the next day', function (string $localTime, bool $isOpen) {
    $lateNight = new WeeklyHours([['days' => [5, 7], 'opens_at' => '22:00', 'closes_at' => '02:00']]);

    $this->travelTo(CarbonImmutable::parse($localTime, 'Africa/Cairo'));

    expect($lateNight->isOpenNow())->toBe($isOpen);
})->with([
    'early Friday, which belongs to Thursday' => ['2026-11-27 01:00', false],
    'Friday, before it opens' => ['2026-11-27 21:59', false],
    'late Friday' => ['2026-11-27 23:00', true],
    'early Saturday' => ['2026-11-28 01:59', true],
    'Saturday, as it closes' => ['2026-11-28 02:00', false],
    'late Saturday' => ['2026-11-28 23:00', false],
    'early Monday, after Sunday' => ['2026-11-30 01:00', true],
]);

it('goes by the hotel\'s clock rather than UTC', function () {
    $hours = new WeeklyHours([['days' => [1], 'opens_at' => '00:00', 'closes_at' => '01:00']]);

    $this->travelTo('2026-11-22 22:30:00');

    expect($hours->isOpenNow())->toBeTrue();
});

it('is always open without slots', function () {
    $hours = new WeeklyHours([]);

    expect($hours->isAllDay())->toBeTrue()
        ->and($hours->isOpenNow())->toBeTrue()
        ->and($hours->describe())->toBe(['All day']);
});

it('describes a slot with its days in a row as a range', function (array $days, string $description) {
    $hours = new WeeklyHours([['days' => $days, 'opens_at' => '06:30', 'closes_at' => '10:30']]);

    expect($hours->describe())->toBe(["{$description} 06:30–10:30"]);
})->with([
    'every day' => [[1, 2, 3, 4, 5, 6, 7], 'Every day'],
    'one day' => [[3], 'Wed'],
    'two days in a row' => [[5, 6], 'Fri, Sat'],
    'days over the end of the week, ticked in any order' => [['7', '4', '1', '3', '2'], 'Sun–Thu'],
    'a range and a single day' => [[1, 2, 3, 6], 'Mon–Wed, Sat'],
]);
