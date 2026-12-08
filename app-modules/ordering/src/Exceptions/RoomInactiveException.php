<?php

namespace Modules\Ordering\Exceptions;

final class RoomInactiveException extends OrderNotPlacedException
{
    public function __construct()
    {
        parent::__construct('This room cannot place orders at the moment.');
    }

    public function errors(): array
    {
        return ['room' => [$this->getMessage()]];
    }
}
