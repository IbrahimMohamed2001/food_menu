<?php

namespace Modules\Menu\Contracts;

/**
 * Tells the menu API whether guests may currently order, without the menu module knowing about orders.
 */
interface ReportsOrderingStatus
{
    public function isEnabled(): bool;

    public function message(): ?string;
}
