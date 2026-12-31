<?php

namespace Modules\Ordering\Database\Seeders;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Carbon;
use SplMinHeap;

/**
 * Plays demo events in the order they happened, each with the clock set to its own time.
 *
 * Order numbers and the audit log follow the order in which rows are created, so the events of
 * different orders have to be interleaved as they would be in a real hotel.
 */
final class DemoTimeline
{
    /**
     * @var SplMinHeap<array{0: int, 1: int, 2: Closure(): void}> by time, then in the order they were added
     */
    private SplMinHeap $events;

    private int $eventCount = 0;

    public function __construct()
    {
        $this->events = new SplMinHeap;
    }

    /**
     * An event may add later ones while it plays.
     *
     * @param  Closure(): void  $event
     */
    public function at(CarbonInterface $time, Closure $event): void
    {
        $this->events->insert([$time->getTimestamp(), $this->eventCount++, $event]);
    }

    public function play(): void
    {
        $previousTestNow = Carbon::getTestNow();

        try {
            while (! $this->events->isEmpty()) {
                [$timestamp, , $event] = $this->events->extract();

                Carbon::setTestNow(Carbon::createFromTimestampUTC($timestamp));

                $event();
            }
        } finally {
            Carbon::setTestNow($previousTestNow);
        }
    }
}
