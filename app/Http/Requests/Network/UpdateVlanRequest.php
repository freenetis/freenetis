<?php

declare(strict_types=1);

namespace App\Http\Requests\Network;

use App\Http\Forms\Network\VlanForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Vlan;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class UpdateVlanRequest extends FormRequest
{
    use ReadsForm;

    public function authorize(): Response
    {
        return Gate::inspect('update', $this->vlan());
    }

    public function form(): VlanForm
    {
        return VlanForm::for($this->vlan());
    }

    private function vlan(): Vlan
    {
        $vlan = $this->route('vlan');

        return $vlan instanceof Vlan ? $vlan : abort(404);
    }
}
