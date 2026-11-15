<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;

/**
 * A way to reach somebody.
 *
 * The country code travels beside the number rather than glued to the
 * front of it, the way the old version sends it. Both are needed: the
 * number as stored is what the listing orders by, and the number with its
 * prefix is what a message is sent to.
 *
 * @mixin Contact
 *
 * @property Contact $resource
 */
final class ContactResource extends JsonResource
{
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
            'verify' => $this->verify,
            'comment' => $this->whenPivotLoaded('users_contacts', fn (): mixed => $this->pivotComment()),
        ];
    }
}
