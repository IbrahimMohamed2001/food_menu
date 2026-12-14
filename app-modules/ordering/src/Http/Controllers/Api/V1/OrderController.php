<?php

namespace Modules\Ordering\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\Ordering\Actions\PlaceOrder;
use Modules\Ordering\Exceptions\OrderNotPlacedException;
use Modules\Ordering\Http\Requests\PlaceOrderRequest;
use Modules\Ordering\Http\Resources\OrderResource;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\Room;

class OrderController extends Controller
{
    /**
     * GET /api/v1/orders
     *
     * The tablet's room's orders from the last 24 hours, newest first, 20 per page.
     * The status history is left out to keep the list light; GET /orders/{id} returns it.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->visibleToRoom($this->tabletRoom($request))
            ->with(['items', 'room'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);

        return OrderResource::collection($orders);
    }

    /**
     * POST /api/v1/orders
     *
     * Place an order for the tablet's room.
     */
    public function store(PlaceOrderRequest $request, PlaceOrder $placeOrder): JsonResponse
    {
        try {
            $order = $placeOrder->execute(
                device: $request->user(),
                lines: $request->validated('items'),
                notes: $request->validated('notes'),
            );
        } catch (OrderNotPlacedException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        }

        return OrderResource::make($order->load(['items', 'room', 'statusHistories']))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/v1/orders/{publicId}
     *
     * One order by its public id, with its status history for the tablet's timeline.
     * Orders from other rooms or older than 24 hours are not found.
     */
    public function show(Request $request, string $publicId): OrderResource
    {
        $order = Order::query()
            ->visibleToRoom($this->tabletRoom($request))
            ->with(['items', 'room', 'statusHistories'])
            ->where('public_id', $publicId)
            ->firstOrFail();

        return OrderResource::make($order);
    }

    private function tabletRoom(Request $request): Room
    {
        /** @var Device $device */
        $device = $request->user();

        return $device->room;
    }
}
