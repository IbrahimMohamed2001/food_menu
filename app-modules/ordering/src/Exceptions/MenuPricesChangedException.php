<?php

namespace Modules\Ordering\Exceptions;

use App\Support\Money;
use Modules\Menu\Models\MenuItem;

/**
 * The guest saw a price that is no longer current, for example because staff changed it after the
 * tablet loaded the menu. The tablet reloads the menu and shows the new price before ordering again.
 */
final class MenuPricesChangedException extends OrderNotPlacedException
{
    /**
     * @param  array<int, MenuItem>  $menuItemsByLine  The item on each such line, keyed by the line's zero-based position.
     */
    public function __construct(public readonly array $menuItemsByLine)
    {
        parent::__construct('The price of an item in your order has changed.');
    }

    public function errors(): array
    {
        $errors = [];

        foreach ($this->menuItemsByLine as $lineIndex => $menuItem) {
            $errors["items.{$lineIndex}.unit_price"] = [
                "The price of {$menuItem->name} is now ".Money::format($menuItem->price).'.',
            ];
        }

        return $errors;
    }
}
