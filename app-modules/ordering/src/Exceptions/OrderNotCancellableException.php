<?php

namespace Modules\Ordering\Exceptions;

use Exception;

/**
 * The guest tried to cancel an order that is no longer pending. Once staff have confirmed it,
 * the guest has to call. The API returns this as a 422 with the error key `status`.
 */
final class OrderNotCancellableException extends Exception
{
    public function __construct()
    {
        parent::__construct('This order can no longer be cancelled from the tablet. Please call us to cancel it.');
    }

    /**
     * The errors for the API response.
     *
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return ['status' => [$this->getMessage()]];
    }
}
