<?php

namespace Modules\Hotel\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Hotel\Models\HotelProfile;

/**
 * @mixin HotelProfile
 */
class HotelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'logo_url' => $this->logoUrl($request),
        ];
    }
}
