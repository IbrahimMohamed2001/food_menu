<?php

namespace Modules\Menu\Http\Resources;

use App\Support\Money;
use App\Support\PublicFileUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Menu\Models\MenuItem;

/**
 * @mixin MenuItem
 */
class MenuItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'image_url' => PublicFileUrl::for($this->image, $request),
            'price' => Money::toArray($this->price),
            'is_available' => $this->is_available,
            'preparation_minutes' => $this->preparation_minutes,
        ];
    }
}
