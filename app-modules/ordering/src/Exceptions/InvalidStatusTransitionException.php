<?php

namespace Modules\Ordering\Exceptions;

use Exception;
use Modules\Ordering\Enums\OrderStatus;

final class InvalidStatusTransitionException extends Exception
{
    public function __construct(OrderStatus $from, OrderStatus $to)
    {
        parent::__construct("An order cannot move from {$from->getLabel()} to {$to->getLabel()}.");
    }
}
