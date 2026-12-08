<?php

namespace Modules\Menu\Support;

use Modules\Menu\Contracts\ReportsOrderingStatus;

final class AlwaysOpenOrderingStatus implements ReportsOrderingStatus
{
    public function isEnabled(): bool
    {
        return true;
    }

    public function message(): ?string
    {
        return null;
    }
}
