<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Addresses\CountryName;
use App\Models\AddressPoint;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Legacy sent the address composed into one line; the parts travel separately
 * because a card, a map query and an export each need a different line.
 *
 * @mixin AddressPoint
 */
final class AddressPointResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'street' => $this->whenLoaded('street', fn (): ?string => $this->street?->street),
            'street_number' => $this->street_number,
            'town' => $this->whenLoaded('town', fn (): ?string => $this->town?->town),
            'quarter' => $this->whenLoaded('town', fn (): ?string => $this->town?->quarter),
            'zip_code' => $this->whenLoaded('town', fn (): ?string => $this->town?->zip_code),
            'country' => $this->whenLoaded('country', fn (): ?string => $this->country instanceof Country ? CountryName::of($this->country) : null),
            ...$this->coordinates(),
        ];
    }

    /**
     * Legacy `gpsx` is the latitude, while PostGIS stores the longitude as X, so
     * the two swap on the way out. Without `withCoordinates()` they are absent
     * rather than null.
     *
     * @return array<string, float|null>
     */
    private function coordinates(): array
    {
        $point = $this->resource;

        if (! $point instanceof AddressPoint) {
            return [];
        }

        $attributes = $point->getAttributes();

        if (! array_key_exists('latitude', $attributes)) {
            return [];
        }

        $latitude = $attributes['latitude'];
        $longitude = $attributes['longitude'] ?? null;

        return [
            'latitude' => is_numeric($latitude) ? (float) $latitude : null,
            'longitude' => is_numeric($longitude) ? (float) $longitude : null,
        ];
    }
}
