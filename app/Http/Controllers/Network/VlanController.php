<?php

declare(strict_types=1);

namespace App\Http\Controllers\Network;

use App\Domain\Archive\Actions\ArchiveRecord;
use App\Domain\Network\Actions\SaveVlan;
use App\Domain\Network\Queries\VlansOverview;
use App\Http\Controllers\Controller;
use App\Http\Forms\Network\VlanForm;
use App\Http\Requests\Archive\ArchiveRequest;
use App\Http\Requests\Network\StoreVlanRequest;
use App\Http\Requests\Network\UpdateVlanRequest;
use App\Http\Resources\FormResource;
use App\Http\Resources\VlanResource;
use App\Http\Resources\WriteAnswer;
use App\Http\Tables\Network\VlanActions;
use App\Http\Tables\Network\VlanTable;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Legacy `Vlans_Controller`. Its delete archives here: the VLAN keeps its rows in `ifaces_vlans`, so restoring it
 * puts it back on its ports; deleting for good is `VlanDeletionController`.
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
        return FormResource::make(VlanForm::for(new Vlan));
    }

    public function store(StoreVlanRequest $request, SaveVlan $save): WriteAnswer
    {
        $vlan = $save->handle(new Vlan, $request->values());

        return WriteAnswer::of($vlan, (string) __('vlans.messages.saved'))->created();
    }

    public function show(Vlan $vlan, #[CurrentUser] User $user): VlanResource
    {
        $actions = VlanActions::for($user, $vlan);

        return VlanResource::make($vlan)
            ->withSections()
            ->withActions($actions->names())
            ->additional(['meta' => ['actions' => $actions->meta()]]);
    }

    public function edit(Vlan $vlan): FormResource
    {
        return FormResource::make(VlanForm::for($vlan));
    }

    public function update(UpdateVlanRequest $request, Vlan $vlan, SaveVlan $save): WriteAnswer
    {
        $save->handle($vlan, $request->values());

        return WriteAnswer::of($vlan, (string) __('vlans.messages.saved'));
    }

    public function destroy(ArchiveRequest $request, Vlan $vlan, ArchiveRecord $archive, #[CurrentUser] User $user): WriteAnswer
    {
        $archive->handle($vlan, $user, $request->note());

        return WriteAnswer::of($vlan, (string) __('vlans.messages.archived'));
    }
}
