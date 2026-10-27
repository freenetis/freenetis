<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Version\ServerDescription;
use Illuminate\Http\JsonResponse;

/**
 * `GET /version` — nezverzované, bez přihlášení a bez session (5.3).
 *
 * `no-cache`, protože moduly přepíná správce za běhu a frontend se na ně
 * ptá právě proto, aby věděl, co je teď zapnuté.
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
