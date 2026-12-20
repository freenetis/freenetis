<?php

declare(strict_types=1);

namespace App\Http\Controllers\Network;

use App\Domain\Network\Queries\VlansOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Network\VlanTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The values of a column of the VLANs to pick under its filter, among the VLANs the rest of the address asks for.
 */
final class VlanFilterValueController extends Controller
{
    public function index(Request $request, string $filter, VlansOverview $vlans, #[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(VlanTable::for($user)->values($vlans->query(), $request, $filter));
    }
}
