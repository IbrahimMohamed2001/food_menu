<?php

namespace Modules\Menu\Filament\Resources\MenuItems\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Menu\Filament\Resources\MenuItems\MenuItemResource;

class CreateMenuItem extends CreateRecord
{
    protected static string $resource = MenuItemResource::class;
}
