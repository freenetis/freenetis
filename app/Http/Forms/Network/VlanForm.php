<?php

declare(strict_types=1);

namespace App\Http\Forms\Network;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Models\Vlan;
use App\Support\Tenancy\Tenancy;
use Illuminate\Validation\Rule;

/**
 * Legacy `Vlans_Controller::add` and `edit`. The tag is required on edit too and stays within 1–4094, the range
 * 802.1Q has room for, where legacy takes any number that is not negative; the preflight reports a VLAN outside it.
 */
final class VlanForm extends Form
{
    protected string $translations = 'vlans';

    public function submit(): array
    {
        $key = $this->model?->getKey();

        return is_int($key) ? ['method' => 'PUT', 'uri' => 'vlans/'.$key] : ['method' => 'POST', 'uri' => 'vlans'];
    }

    /** The tag is unique among the VLANs of the tenant the VLAN is in, or is written into. */
    private function tenant(): ?int
    {
        return $this->model instanceof Vlan && $this->model->exists ? $this->model->tenant_id : app(Tenancy::class)->writing();
    }

    protected function schema(): array
    {
        return [
            Group::make('basic')->fields(
                Field::text('name')->rules(['required', 'string', 'min:3', 'max:250']),
                Field::number('tag_802_1q')->stepper()->rules([
                    'required',
                    'integer',
                    'between:1,4094',
                    Rule::unique('vlans', 'tag_802_1q')->ignore($this->model?->getKey())->withoutTrashed()
                        ->where('tenant_id', $this->tenant()),
                ]),
                Field::textarea('comment')->rules(['nullable', 'string', 'max:254']),
            ),
        ];
    }
}
