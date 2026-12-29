<?php

namespace App\Support;

/**
 * Weekly opening hours on the hotel's clock (M14), as time slots: the days a slot applies to
 * (ISO weekdays, 1 = Monday) and its opening and closing times.
 *
 * A slot that closes before it opens crosses midnight and belongs to the day it opens. Without
 * slots there are no hours to keep, so it is always open.
 */
final class WeeklyHours
{
    public const array EVERY_DAY = [1, 2, 3, 4, 5, 6, 7];

    private const array DAY_NAMES = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    /**
     * @var list<array{days: list<int>, opens_at: string, closes_at: string}>
     */
    public readonly array $slots;

    /**
     * @param  iterable<array{days: array<int|string>, opens_at: string, closes_at: string}>  $slots  times as HH:MM
     */
    public function __construct(iterable $slots)
    {
        $this->slots = collect($slots)
            ->map(fn (array $slot): array => [
                'days' => collect($slot['days'])->map(fn (int|string $day): int => (int) $day)->unique()->sort()->values()->all(),
                'opens_at' => $slot['opens_at'],
                'closes_at' => $slot['closes_at'],
            ])
            ->values()
            ->all();
    }

    /**
     * Whether there are no slots, so it is open all day, every day.
     */
    public function isAllDay(): bool
    {
        return $this->slots === [];
    }

    public function isOpenNow(): bool
    {
        if ($this->isAllDay()) {
            return true;
        }

        $now = now(config('app.display_timezone'));
        $time = $now->format('H:i');
        $today = $now->isoWeekday();
        $yesterday = $today === 1 ? 7 : $today - 1;

        foreach ($this->slots as ['days' => $days, 'opens_at' => $opensAt, 'closes_at' => $closesAt]) {
            $isOpen = self::crossesMidnight($opensAt, $closesAt)
                ? (in_array($today, $days, true) && $time >= $opensAt) || (in_array($yesterday, $days, true) && $time < $closesAt)
                : in_array($today, $days, true) && $time >= $opensAt && $time < $closesAt;

            if ($isOpen) {
                return true;
            }
        }

        return false;
    }

    /**
     * The hours for staff, one line a slot, such as "Sun–Thu 06:30–10:30".
     *
     * @return list<string>
     */
    public function describe(): array
    {
        if ($this->isAllDay()) {
            return ['All day'];
        }

        return array_map(
            fn (array $slot): string => sprintf('%s %s–%s', self::describeDays($slot['days']), $slot['opens_at'], $slot['closes_at']),
            $this->slots,
        );
    }

    /**
     * Whether a slot closes on the day after it opens. Times are HH:MM, so they compare as text.
     */
    public static function crossesMidnight(string $opensAt, string $closesAt): bool
    {
        return $closesAt < $opensAt;
    }

    /**
     * Names the days, with three or more in a row as a range. A range may run over the end of the
     * week, because weekends differ by country: "Sun–Thu".
     *
     * @param  list<int>  $days
     */
    private static function describeDays(array $days): string
    {
        if ($days === self::EVERY_DAY) {
            return 'Every day';
        }

        $names = [];

        foreach ($days as $firstDay) {
            if (in_array($firstDay === 1 ? 7 : $firstDay - 1, $days, true)) {
                continue; // Part of a run that started on an earlier day.
            }

            $run = [];

            for ($day = $firstDay; in_array($day, $days, true); $day = $day === 7 ? 1 : $day + 1) {
                $run[] = self::DAY_NAMES[$day];
            }

            $names[] = count($run) >= 3 ? $run[0].'–'.end($run) : implode(', ', $run);
        }

        return implode(', ', $names);
    }
}
