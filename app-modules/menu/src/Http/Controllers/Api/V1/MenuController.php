<?php

namespace Modules\Menu\Http\Controllers\Api\V1;

use App\Support\Money;
use App\Support\Percentage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Menu\Contracts\ReportsCharges;
use Modules\Menu\Contracts\ReportsOrderingStatus;
use Modules\Menu\Http\Resources\MenuCategoryResource;
use Modules\Menu\Http\Resources\MenuItemResource;
use Modules\Menu\Models\MenuCategory;

class MenuController extends Controller
{
    /**
     * GET /api/v1/menu
     *
     * The categories that are open now, and their items (archived items are dropped by the soft-delete scope).
     * Every item is listed once; categories reference items by id in their own order.
     */
    public function show(Request $request, ReportsOrderingStatus $orderingStatus, ReportsCharges $charges): JsonResponse
    {
        $categories = MenuCategory::query()
            ->open()
            ->with('items')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $items = $categories->pluck('items')->flatten()->unique('id')->values();

        return response()->json([
            'data' => [
                'ordering' => [
                    'enabled' => $orderingStatus->isEnabled(),
                    'message' => $orderingStatus->message(),
                ],
                'currency' => Money::currency(),
                'charges' => [
                    'service_charge' => Percentage::toArray($charges->serviceChargeRate()),
                    'tax' => Percentage::toArray($charges->taxRate()),
                    'delivery_fee' => Money::toArray($charges->deliveryFee()),
                    'prices_include_tax' => $charges->pricesIncludeTax(),
                ],
                'categories' => MenuCategoryResource::collection($categories)->resolve($request),
                'items' => MenuItemResource::collection($items)->resolve($request),
            ],
        ]);
    }
}
