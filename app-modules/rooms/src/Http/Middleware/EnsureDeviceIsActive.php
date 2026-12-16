<?php

namespace Modules\Rooms\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Rooms\Models\Device;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the authenticated Sanctum tokenable is an active, unrevoked Device.
 *
 * A missing/unknown token already results in 401 from the Sanctum middleware.
 * This middleware adds the 403 check: a known token that belongs to a revoked
 * device is not allowed to proceed. It also records the tablet's contact and the
 * app version it reports, for the Rooms screen (M9).
 */
class EnsureDeviceIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $device = $request->user();

        if (! ($device instanceof Device) || ! $device->isActive()) {
            abort(403, 'This device has been revoked or is not paired to a room.');
        }

        $device->recordContact($this->appVersion($request));

        return $next($request);
    }

    /**
     * The app version the tablet reports in X-App-Version, or null when it sends none or more
     * than the 50 characters a version can have.
     */
    private function appVersion(Request $request): ?string
    {
        $appVersion = trim((string) $request->header('X-App-Version'));

        return $appVersion === '' || mb_strlen($appVersion) > 50 ? null : $appVersion;
    }
}
