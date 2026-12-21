<?php

declare(strict_types=1);

namespace App\Http\Controllers\Network;

use App\Domain\Activity\Queries\ActivityOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Network\VlanActivityTable;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The history of a VLAN, archived or not. */
final class VlanActivityController extends Controller
{
    public function index(Request $request, Vlan $vlan, ActivityOverview $activities, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = VlanActivityTable::for($user, $vlan);

        return $table->answer($table->rows($activities->of($vlan), $request));
    }
}
