<?php

namespace Modules\Ordering\Exceptions;

use Exception;

/**
 * A business rule refused an order. The API returns these as 422 responses.
 */
abstract class OrderNotPlacedException extends Exception
{
    /**
     * The errors for the API response, keyed by the field or rule that failed.
     *
     * @return array<string, list<string>>
     */
    abstract public function errors(): array;
}
