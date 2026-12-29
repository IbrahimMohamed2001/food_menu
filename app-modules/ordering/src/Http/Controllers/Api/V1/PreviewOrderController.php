<?php

namespace Modules\Ordering\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Ordering\Actions\QuoteOrder;
use Modules\Ordering\Exceptions\OrderNotPlacedException;
use Modules\Ordering\Http\Requests\PlaceOrderRequest;
use Modules\Ordering\Http\Resources\OrderTotalsResource;

class PreviewOrderController extends Controller
{
    /**
     * POST /api/v1/orders/preview
     *
     * The totals of the cart, without placing the order. It takes the same body as POST /orders and
     * refuses the same orders, so the cart shows a problem before the guest submits.
     */
    public function __invoke(PlaceOrderRequest $request, QuoteOrder $quoteOrder): OrderTotalsResource|JsonResponse
    {
        try {
            $quote = $quoteOrder->execute($request->user(), $request->validated('items'));
        } catch (OrderNotPlacedException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        }

        return OrderTotalsResource::make($quote->totals);
    }
}
