<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AddressPoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A place on the map, in parts.
 *
 * The old version sent the address already composed into one line
 * ("Osvobození 123, Slavičín-Hrádek, 763 21") because its views could not
 * do it themselves. The parts travel separately here and the page writes
 * the line it needs — a card, a map query and an export each want a
 * different one.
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
            'country' => $this->whenLoaded('country', fn (): ?string => $this->country?->country_name),
            ...$this->coordinates(),
        ];
    }

    /**
     * Latitude and longitude, named after what they are.
     *
     * The old version calls them `gpsx` and `gpsy`, where `gpsx` is the
     * latitude — `gps::degrees()` renders it as "N". PostGIS stores the
     * longitude as X, so the two swap on the way out, and the names are the
     * only thing that kept it straight. `withCoordinates()` is what puts
     * them on the model; without it they are absent rather than null.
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
