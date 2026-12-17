<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Version\ServerDescription;
use Illuminate\Http\JsonResponse;

/**
 * Unversioned, no login, no session. `no-cache` because an administrator
 * toggles modules at runtime and the frontend asks what is enabled now.
 */
class VersionController extends Controller
{
    public function __invoke(ServerDescription $server): JsonResponse
    {
        return response()
            ->json($server->toArray())
            ->header('Cache-Control', 'no-cache');
    }
}
