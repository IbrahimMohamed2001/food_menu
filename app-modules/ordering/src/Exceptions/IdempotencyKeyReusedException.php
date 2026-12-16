<?php

namespace Modules\Ordering\Exceptions;

/**
 * The tablet reused a checkout's Idempotency-Key for a different order. A retry must send the
 * same body as the first attempt; a new checkout needs a new key.
 */
final class IdempotencyKeyReusedException extends OrderNotPlacedException
{
    public function __construct()
    {
        parent::__construct('This Idempotency-Key was already used for a different order.');
    }

    public function errors(): array
    {
        return ['idempotency_key' => [$this->getMessage()]];
    }
}
