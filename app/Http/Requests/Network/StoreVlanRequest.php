<?php

declare(strict_types=1);

namespace App\Http\Requests\Network;

use App\Http\Requests\UiFormRequest;

/**
 * Rules of the legacy `Vlans_Controller::add`. `digits_between:1,9` is
 * `valid_digit` with an upper bound: legacy lets any length through and fails
 * on the column range.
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
