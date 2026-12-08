<?php

namespace Modules\Ordering\Exceptions;

final class OrderingPausedException extends OrderNotPlacedException
{
    public function __construct(?string $pausedMessage)
    {
        parent::__construct($pausedMessage ?: 'Ordering is paused at the moment. Please try again later.');
    }

    public function errors(): array
    {
        return ['ordering' => [$this->getMessage()]];
    }
}
