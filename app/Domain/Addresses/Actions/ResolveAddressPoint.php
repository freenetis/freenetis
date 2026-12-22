<?php

declare(strict_types=1);

namespace App\Domain\Addresses\Actions;

use App\Domain\Addresses\AddressInput;
use App\Domain\Addresses\Coordinates;
use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\HouseNumber;
use App\Domain\Addresses\Queries\AddressPoints;
use App\Domain\Addresses\Queries\Places;
use App\Models\AddressPoint;
use App\Models\Street;
use App\Models\Town;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * The point an address stands for: one we have, or a new one. Points are shared by members, devices and tenants, so
 * none is renamed, moved or left without its coordinates here; a complete address lacking them only gets them.
 */
final readonly class ResolveAddressPoint
{
    public function __construct(private AddressPoints $points, private Places $places, private CreatePlace $create) {}

    /** @param  AddressPoint|null  ...$held  the points the record has now, archived ones too, kept wherever one still fits */
    public function handle(AddressInput $address, ?AddressPoint ...$held): AddressPoint
    {
        $held = $this->points->read(...array_map(static fn (AddressPoint $point): int => $point->id, array_filter($held)));
        $this->places->lock();
        $town = $this->town($address);
        $street = $this->street($address, $town, $held);
        $number = $address->streetNumber === null ? null : HouseNumber::tidy($address->streetNumber);
        $same = $held->filter(static fn (AddressPoint $point): bool => $point->isAt($address->countryId, $town->id, $street?->id, $number))
            ->merge($this->points->at($address->countryId, $town->id, $street?->id, $number))
            ->unique('id')->values();
        $complete = $street instanceof Street && HouseNumber::isComplete($number);
        $place = $address->coordinates;

        if (! $place instanceof Coordinates) {
            $kept = $same->first(static fn (AddressPoint $point): bool => $held->contains('id', $point->id));

            return $kept ?? $this->unlocated($same, $complete) ?? $this->created($address, $town, $street, $number);
        }

        $near = $same->first(static fn (AddressPoint $point): bool => Coordinates::of($point)?->isNear($place) === true);

        if ($near instanceof AddressPoint) {
            return $near;
        }

        $bare = $complete ? $same->first(static fn (AddressPoint $point): bool => ! Coordinates::of($point) instanceof Coordinates) : null;

        if (! $bare instanceof AddressPoint) {
            return $this->created($address, $town, $street, $number);
        }

        // Without the two numbers `withCoordinates()` read beside the row, which are no columns.
        $located = AddressPoint::query()->withTrashed()->findOrFail($bare->id);
        $located->update(['gps' => $place->toEwkt()]);

        return $located;
    }

    /**
     * The point for an address told without coordinates. A bare town says too little to be one of its places.
     *
     * @param  Collection<int, AddressPoint>  $same
     */
    private function unlocated(Collection $same, bool $complete): ?AddressPoint
    {
        if ($complete) {
            return $same->first(static fn (AddressPoint $point): bool => Coordinates::of($point) instanceof Coordinates) ?? $same->first();
        }

        return $same->first(static fn (AddressPoint $point): bool => (string) $point->name === '' && ! Coordinates::of($point) instanceof Coordinates);
    }

    private function created(AddressInput $address, Town $town, ?Street $street, ?string $number): AddressPoint
    {
        return AddressPoint::query()->create([
            'country_id' => $address->countryId,
            'town_id' => $town->id,
            'street_id' => $street?->id,
            'street_number' => $number,
            'gps' => $address->coordinates?->toEwkt(),
        ]);
    }

    private function town(AddressInput $address): Town
    {
        $chosen = $this->places->chosenTown($address->town);

        if ($chosen instanceof FoundTown) {
            return $this->create->town($chosen);
        }

        return $chosen ?? throw new InvalidArgumentException('The address names no town.');
    }

    /** @param  Collection<int, AddressPoint>  $held */
    private function street(AddressInput $address, Town $town, Collection $held): ?Street
    {
        if ($address->street === null) {
            return null;
        }

        // Some points keep a street of another town; one left as it was is not refused.
        $kept = $held->first(static fn (AddressPoint $point): bool => $point->town_id === $town->id && (string) $point->street_id === (string) $address->street);

        if ($kept instanceof AddressPoint) {
            return $kept->street;
        }

        $chosen = $this->places->chosenStreet($address->street, $this->places->chosenTown($address->town));

        if (is_string($chosen)) {
            return $this->create->street($town, $chosen);
        }

        return $chosen ?? throw new InvalidArgumentException('The address names a street of another town.');
    }
}
