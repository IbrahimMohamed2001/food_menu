<?php

namespace Modules\Ordering\Exceptions;

final class MenuItemsUnavailableException extends OrderNotPlacedException
{
    /**
     * @param  list<int>  $lineIndexes  Zero-based positions of the lines whose item cannot be ordered.
     */
    public function __construct(public readonly array $lineIndexes)
    {
        parent::__construct('This item is no longer available.');
    }

    public function errors(): array
    {
        $errors = [];

        foreach ($this->lineIndexes as $lineIndex) {
            $errors["items.{$lineIndex}.menu_item_id"] = [$this->getMessage()];
        }

        return $errors;
    }
}
