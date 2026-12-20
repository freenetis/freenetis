<?php

declare(strict_types=1);

namespace App\Http\Controllers\Network;

use App\Domain\Network\Queries\DevicesOnVlan;
use App\Http\Controllers\Controller;
use App\Http\Tables\Network\VlanDeviceTable;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The devices with an interface on a VLAN.
 */
final class VlanDeviceController extends Controller
{
    public function index(Request $request, Vlan $vlan, DevicesOnVlan $devices, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = VlanDeviceTable::for($user, $vlan);

        return $table->answer($table->rows($devices->of($vlan, __('vlan_devices.port')), $request));
    }
}
