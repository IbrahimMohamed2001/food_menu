<?php

namespace Modules\Menu\Http\Resources;

use App\Support\Money;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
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
        /** @var FilesystemAdapter $publicDisk */
        $publicDisk = Storage::disk('public');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'image_url' => $this->image ? $publicDisk->url($this->image) : null,
            'price' => Money::toArray($this->price),
            'is_available' => $this->is_available,
            'preparation_minutes' => $this->preparation_minutes,
        ];
    }
}
