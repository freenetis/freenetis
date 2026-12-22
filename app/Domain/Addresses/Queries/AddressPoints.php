<?php

declare(strict_types=1);

namespace App\Domain\Addresses\Queries;

use App\Models\AddressPoint;
use App\Models\Country;
use App\Support\Database\TextMatch;
use Illuminate\Database\Eloquent\Collection;

final readonly class AddressPoints
{
    private const int OFFERED = 10;

    /**
     * The points a record has, in the order asked, archived ones too.
     *
     * @return Collection<int, AddressPoint>
     */
    public function read(int ...$ids): Collection
    {
        return AddressPoint::query()->withTrashed()->withCoordinates()->with('street')->whereKey($ids)->get()
            ->sortBy(static fn (AddressPoint $point): int => (int) array_search($point->id, $ids, true))->values();
    }

    /**
     * The points of one address, the oldest first; more of them differ by their coordinates.
     *
     * @return Collection<int, AddressPoint>
     */
    public function at(int $country, int $town, ?int $street, ?string $number): Collection
    {
        return AddressPoint::query()->withCoordinates()
            ->where('country_id', $country)
            ->where('town_id', $town)
            ->where('street_id', $street)
            ->orderBy('id')
            ->get()
            ->filter(static fn (AddressPoint $point): bool => $point->isAt($country, $town, $street, $number))
            ->values();
    }

    /**
     * Points whose name or address holds every word, each address once.
     *
     * @return Collection<int, AddressPoint>
     */
    public function search(string $search): Collection
    {
        $places = AddressPoint::query()->withCoordinates()
            ->whereIn('address_points.country_id', Country::query()->where('enabled', true)->select('id'))
            ->leftJoin('streets', 'streets.id', '=', 'address_points.street_id')
            ->leftJoin('towns', 'towns.id', '=', 'address_points.town_id')
            ->selectRaw("concat_ws(' ', address_points.name, streets.street, address_points.street_number, towns.town, towns.quarter, towns.zip_code) AS place");
        $points = AddressPoint::query()->fromSub($places, 'address_points');

        foreach (preg_split('/[\s,]+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            TextMatch::like($points, 'address_points.place', $word);
        }

        return $points->with(['street', 'town', 'country'])
            ->orderByRaw('latitude IS NULL')->orderBy('place')->orderBy('id')
            ->limit(self::OFFERED * 3)->get()
            ->unique(static fn (AddressPoint $point): string => json_encode([$point->name, $point->country_id, $point->town_id, $point->street_id, $point->street_number], JSON_THROW_ON_ERROR))
            ->take(self::OFFERED)->values();
    }
}
