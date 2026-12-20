<?php

declare(strict_types=1);

namespace App\Http\Controllers\Network;

use App\Domain\Network\Actions\RestoreVlan;
use App\Http\Controllers\Controller;
use App\Http\Resources\VlanResource;
use App\Models\Vlan;

/** Brings an archived VLAN back, to every port that carried it. */
final class VlanRestorationController extends Controller
{
    public function update(Vlan $vlan, RestoreVlan $restore): VlanResource
    {
        return VlanResource::make($restore->handle($vlan))
            ->additional(['meta' => ['message' => __('vlans.messages.restored')]]);
    }
}
