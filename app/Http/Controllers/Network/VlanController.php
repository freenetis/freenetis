<?php

declare(strict_types=1);

namespace App\Http\Controllers\Network;

use App\Domain\Network\Queries\VlansOverview;
use App\Http\Controllers\Controller;
use App\Http\Forms\Network\VlanForm;
use App\Http\Requests\Network\StoreVlanRequest;
use App\Http\Requests\Network\UpdateVlanRequest;
use App\Http\Resources\FormResource;
use App\Http\Resources\VlanResource;
use App\Http\Tables\Network\VlanActions;
use App\Http\Tables\Network\VlanTable;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Legacy `Vlans_Controller`. A VLAN is deleted for good, its rows in `ifaces_vlans` by the cascade, even where it is
 * the port's default VLAN; legacy does the same.
 */
final class VlanController extends Controller
{
    public function index(Request $request, VlansOverview $vlans, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = VlanTable::for($user);

        return $table->answer($table->rows($vlans->query(), $request));
    }

    public function create(): FormResource
    {
        return FormResource::make(VlanForm::for());
    }

    public function store(StoreVlanRequest $request): JsonResponse
    {
        $vlan = Vlan::create($request->values());

        return VlanResource::make($vlan)
            ->additional(['meta' => ['message' => __('vlans.messages.saved')]])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Vlan $vlan, #[CurrentUser] User $user): VlanResource
    {
        $actions = VlanActions::for($user, $vlan);

        return VlanResource::make($vlan)
            ->withActions($actions->names())
            ->additional(['meta' => ['actions' => $actions->meta()]]);
    }

    public function edit(Vlan $vlan): FormResource
    {
        return FormResource::make(VlanForm::for($vlan));
    }

    public function update(UpdateVlanRequest $request, Vlan $vlan): VlanResource
    {
        $vlan->update($request->values());

        return VlanResource::make($vlan)->additional(['meta' => ['message' => __('vlans.messages.saved')]]);
    }

    public function destroy(Vlan $vlan): JsonResponse
    {
        $vlan->delete();

        return response()->json(['meta' => ['message' => __('vlans.messages.deleted')]]);
    }
}
