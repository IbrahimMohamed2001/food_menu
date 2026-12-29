<?php

namespace Modules\Ordering\Exceptions;

final class KitchenClosedException extends OrderNotPlacedException
{
    public function __construct(?string $kitchenClosedMessage)
    {
        parent::__construct($kitchenClosedMessage ?: 'The kitchen is closed at the moment. Please try again later.');
    }

    public function errors(): array
    {
        return ['ordering' => [$this->getMessage()]];
    }
}
