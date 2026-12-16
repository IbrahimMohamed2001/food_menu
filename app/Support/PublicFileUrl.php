<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Links that the tablet API gives for files on the public disk, such as menu photos.
 *
 * Each link starts with the address the request came in on, not with APP_URL, so the tablet loads
 * the pictures from the same server it reached, however APP_URL is set. `php artisan storage:link`
 * serves the public disk under `/storage`.
 */
final class PublicFileUrl
{
    /**
     * The link to a file on the public disk, or null when there is no file.
     */
    public static function for(?string $path, Request $request): ?string
    {
        if (blank($path)) {
            return null;
        }

        return $request->root().'/storage/'.ltrim($path, '/');
    }
}
