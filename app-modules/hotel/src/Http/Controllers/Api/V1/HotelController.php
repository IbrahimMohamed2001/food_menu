<?php

namespace Modules\Hotel\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Hotel\Http\Resources\HotelResource;
use Modules\Hotel\Models\HotelProfile;

class HotelController extends Controller
{
    /**
     * GET /api/v1/hotel
     *
     * Answers without a token, so the tablet can show "Connected to <hotel name>" as soon as the
     * installer has typed the backend URL, before pairing. It returns nothing but the name and the logo.
     */
    public function show(): JsonResponse
    {
        // Always 200: the first request creates the profile row, and a resource for a model created
        // in the same request would otherwise answer 201 Created.
        return (new HotelResource(HotelProfile::current()))
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }
}
