<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Contacts\NationalNumbers;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\Contact;
use App\Models\Country;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;

/**
 * @mixin Contact
 *
 * @property Contact $resource
 */
final class PrivateContactResource extends JsonResource
{
    use ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $pivot = $this->resource->getRelationValue('pivot');
        $country = $this->countries->first();

        return [
            'id' => $this->id,
            'description' => $pivot instanceof Pivot ? $pivot->getAttribute('description') : null,
            'type' => $this->type,
            'type_name' => $this->contactType?->translatedIn(App::getLocale()),
            'value' => $this->value,
            'country_code' => $country?->country_code,
            'country' => $country instanceof Country ? NationalNumbers::flagOf($country) : null,
            'actions' => $this->actions(),
        ];
    }
}
