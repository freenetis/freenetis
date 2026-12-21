<?php

declare(strict_types=1);

namespace App\Http\Controllers\Network;

use App\Domain\Archive\Actions\DeleteRecord;
use App\Http\Controllers\Controller;
use App\Models\Vlan;
use Illuminate\Http\JsonResponse;

/**
 * Deletes an archived VLAN for good, its rows in `ifaces_vlans` by the cascade, even where it is the port's default
 * VLAN; legacy deletes the same way.
 */
final class VlanDeletionController extends Controller
{
    public function destroy(Vlan $vlan, DeleteRecord $delete): JsonResponse
    {
        $delete->handle($vlan);

        return response()->json(['meta' => ['message' => __('vlans.messages.deleted')]]);
    }
}
