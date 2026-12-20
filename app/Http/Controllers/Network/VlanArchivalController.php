<?php

declare(strict_types=1);

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Http\Forms\Archive\ArchiveForm;
use App\Http\Resources\FormResource;
use App\Models\Vlan;

/** The dialog that archives a VLAN, with an optional note; `VlanController::destroy` saves it. */
final class VlanArchivalController extends Controller
{
    public function create(Vlan $vlan): FormResource
    {
        return FormResource::make(ArchiveForm::for($vlan));
    }
}
