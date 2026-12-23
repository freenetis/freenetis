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
 * The country code travels beside the number, because the listing orders by the number as stored.
 *
 * @mixin Contact
 *
 * @property Contact $resource
 */
final class ContactResource extends JsonResource
{
    use ListsActions;

    /** The note a user wrote beside this contact, which lives on the pivot. */
    private function pivotComment(): mixed
    {
        $pivot = $this->resource->getRelationValue('pivot');

        return $pivot instanceof Pivot ? $pivot->getAttribute('comment') : null;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'type_name' => $this->whenLoaded(
                'contactType',
                fn (): ?string => $this->contactType?->translatedIn(App::getLocale()),
            ),
            'value' => $this->value,
            'country_code' => $this->whenLoaded(
                'countries',
                fn (): ?string => $this->countries->first()?->country_code,
            ),
            'country' => $this->whenLoaded('countries', function (): ?string {
                $country = $this->countries->first();

                return $country instanceof Country ? NationalNumbers::flagOf($country) : null;
            }),
            // Only an e-mail is ever confirmed.
            'verify' => $this->type === Contact::EMAIL ? $this->verify : null,
            'comment' => $this->whenPivotLoaded('users_contacts', fn (): mixed => $this->pivotComment()),
            'actions' => $this->actions(),
        ];
    }
}
