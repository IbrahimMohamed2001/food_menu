<?php

namespace Modules\Hotel\Models;

use App\Support\PublicFileUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Hotel\Observers\HotelProfileObserver;

/**
 * The installation's single row with the hotel's name and logo (M11). The tablets and the admin
 * panel show them, and administrators change them under Hotel profile on the Settings page.
 *
 * @property string $name
 * @property ?string $logo The logo's path on the public disk.
 */
#[Fillable(['name', 'logo'])]
#[ObservedBy(HotelProfileObserver::class)]
class HotelProfile extends Model
{
    /**
     * A replaced or removed logo is deleted from the disk, so old logos do not fill every backup.
     */
    protected static function booted(): void
    {
        static::updated(function (HotelProfile $profile): void {
            $previousLogo = $profile->getOriginal('logo');

            if ($profile->wasChanged('logo') && filled($previousLogo)) {
                Storage::disk('public')->delete($previousLogo);
            }
        });
    }

    /**
     * The profile row, created at first use with the name typed when the hotel was installed (APP_NAME).
     */
    public static function current(): self
    {
        return static::query()->oldest('id')->firstOrCreate([], ['name' => config('app.name')]);
    }

    /**
     * The link to the logo, on the address the request came in on, or null without a logo.
     */
    public function logoUrl(Request $request): ?string
    {
        return PublicFileUrl::for($this->logo, $request);
    }
}
