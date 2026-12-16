<?php

namespace Modules\Ordering\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modules\Ordering\Exceptions\IdempotencyKeyReusedException;
use Modules\Ordering\Exceptions\OrderNotPlacedException;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;

/**
 * Places an order at most once per checkout (PLAN.md §6.3).
 *
 * The tablet sends one Idempotency-Key per checkout and reuses it on every retry. A retry gets the
 * order the first attempt placed, even if the menu, the prices or the pause switch changed since,
 * instead of a second order. Keys belong to the tablet that sent them.
 */
final class PlaceOrderOnce
{
    public function __construct(private readonly PlaceOrder $placeOrder) {}

    /**
     * Returns the order this checkout placed. Its `wasRecentlyCreated` flag says whether this attempt
     * placed it or an earlier one did.
     *
     * @param  array<int, array<string, mixed>>  $lines  The order lines, as PlaceOrder::execute() takes them.
     *
     * @throws IdempotencyKeyReusedException
     * @throws OrderNotPlacedException
     */
    public function execute(Device $device, string $idempotencyKey, array $lines, ?string $notes): Order
    {
        $requestHash = hash('sha256', json_encode(['items' => $lines, 'notes' => $notes], JSON_THROW_ON_ERROR));

        $placedOrder = $this->findPlacedOrder($device, $idempotencyKey);

        if ($placedOrder !== null) {
            return $this->replay($placedOrder, $requestHash);
        }

        try {
            return DB::transaction(function () use ($device, $idempotencyKey, $lines, $notes, $requestHash): Order {
                $order = $this->placeOrder->execute($device, $lines, $notes);

                // Saved in the order's own transaction: the unique index refuses this attempt
                // if another one with the same key was saved first, and the whole order rolls back.
                $order->forceFill(['idempotency_key' => $idempotencyKey, 'request_hash' => $requestHash])->save();

                return $order;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Two attempts with the same key arrived at the same moment, and the other one was saved first.
            $placedOrder = $this->findPlacedOrder($device, $idempotencyKey) ?? throw $exception;

            return $this->replay($placedOrder, $requestHash);
        }
    }

    private function findPlacedOrder(Device $device, string $idempotencyKey): ?Order
    {
        return Order::query()
            ->whereBelongsTo($device)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    /**
     * @throws IdempotencyKeyReusedException
     */
    private function replay(Order $placedOrder, string $requestHash): Order
    {
        if (! hash_equals((string) $placedOrder->request_hash, $requestHash)) {
            throw new IdempotencyKeyReusedException;
        }

        return $placedOrder;
    }
}
