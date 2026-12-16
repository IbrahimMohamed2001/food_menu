<?php

namespace Modules\Ordering\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Ordering\Actions\CancelOrderFromTablet;
use Modules\Ordering\Exceptions\OrderNotCancellableException;
use Modules\Ordering\Http\Resources\OrderResource;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;

class CancelOrderController extends Controller
{
    /**
     * POST /api/v1/orders/{publicId}/cancel
     *
     * The guest cancels the room's order while it is still pending: 200 with the cancelled order.
     * Once it is no longer pending, 422 with the error key `status`. Orders from other rooms or
     * older than 24 hours are not found, as in GET /orders/{id}.
     */
    public function __invoke(Request $request, string $publicId, CancelOrderFromTablet $cancelOrder): JsonResponse
    {
        /** @var Device $device */
        $device = $request->user();

        $order = Order::query()
            ->visibleToRoom($device->room)
            ->where('public_id', $publicId)
            ->firstOrFail();

        try {
            $cancelledOrder = $cancelOrder->execute($order, $device);
        } catch (OrderNotCancellableException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        }

        return OrderResource::make($cancelledOrder->load(['items', 'room', 'statusHistories']))->response();
    }
}
