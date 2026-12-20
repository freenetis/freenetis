<?php

declare(strict_types=1);

namespace App\Http\Requests\Network;

use App\Http\Forms\Network\VlanForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Vlan;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class StoreVlanRequest extends FormRequest
{
    use ReadsForm;

    public function authorize(): Response
    {
        return Gate::inspect('create', Vlan::class);
    }

    public function form(): VlanForm
    {
        return VlanForm::for();
    }
}
