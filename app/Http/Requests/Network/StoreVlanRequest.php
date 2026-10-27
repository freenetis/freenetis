<?php

declare(strict_types=1);

namespace App\Http\Requests\Network;

use App\Http\Requests\UiFormRequest;

/**
 * Nový VLAN — pravidla z `Vlans_Controller::add` staré verze: jméno
 * `length[3,250]`, tag `valid_digit` a jedinečný (`valid_tag_802_1q`),
 * komentář `length[0,254]`.
 *
 * `digits_between:1,9` je `valid_digit` s horní mezí: stará verze pustí
 * libovolně dlouhé číslo a spadne až na rozsahu sloupce.
 */
class StoreVlanRequest extends UiFormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:250'],
            'tag_802_1q' => ['bail', 'required', 'digits_between:1,9', 'unique:vlans,tag_802_1q'],
            'comment' => ['nullable', 'string', 'max:254'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['tag_802_1q.unique' => __('vlans.tag_taken')];
    }
}
