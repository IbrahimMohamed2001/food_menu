<?php

namespace Modules\Ordering\Exceptions;

use Exception;
use Modules\Ordering\Enums\OrderStatus;

final class StatusReasonRequiredException extends Exception
{
    public function __construct(OrderStatus $status)
    {
        parent::__construct("A reason for the guest is required to mark an order as {$status->getLabel()}.");
    }
}
