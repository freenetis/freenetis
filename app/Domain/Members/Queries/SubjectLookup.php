<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Domain\Addresses\CountryName;
use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\PlaceOffer;
use App\Domain\Addresses\Queries\Places;
use App\Models\Country;
use App\Models\Street;
use App\Models\Town;
use App\Services\Ares\AresClient;
use App\Services\Ares\AresSubject;
use App\Services\ServiceUnavailable;

/** A subject of the register of businesses as the fields of a member take it; places we do not have come as offers. */
final readonly class SubjectLookup
{
    private const string CZECH = 'CZE';

    public function __construct(private AresClient $register, private Places $places, private PlaceOffer $offers) {}

    /**
     * @return array<string, array{value: bool|int|string|null, label?: string}>|null
     *
     * @throws ServiceUnavailable
     */
    public function byIdentifier(string $identifier): ?array
    {
        return $this->filled($this->register->byIdentifier($identifier));
    }

    /**
     * In the town first, then anywhere.
     *
     * @param  mixed  $town  the value of the choice of a town
     * @return array<string, array{value: bool|int|string|null, label?: string}>|null
     *
     * @throws ServiceUnavailable
     */
    public function byName(string $name, mixed $town): ?array
    {
        $chosen = $this->places->chosenTown($town);

        return $this->filled(
            ($chosen === null ? null : $this->register->byName($name, $chosen->town)) ?? $this->register->byName($name),
        );
    }

    /** @return array<string, array{value: bool|int|string|null, label?: string}>|null */
    private function filled(?AresSubject $subject): ?array
    {
        if (! $subject instanceof AresSubject) {
            return null;
        }

        return [
            'organization_name' => ['value' => $subject->name],
            'organization_identifier' => ['value' => $subject->organizationIdentifier],
            'vat_organization_identifier' => ['value' => $subject->vatIdentifier],
            ...$subject->firstName === null ? [] : ['name' => ['value' => $subject->firstName], 'surname' => ['value' => $subject->surname]],
            ...$subject->town instanceof FoundTown ? $this->address($subject, $subject->town) : [],
        ];
    }

    /** @return array<string, array{value: bool|int|string|null, label?: string}> */
    private function address(AresSubject $subject, FoundTown $found): array
    {
        $name = $subject->street ?? $found->quarter;
        $town = $this->places->townLike($found, $name);
        $street = $town instanceof Town ? $this->places->streetLike($town, $name) : null;
        $lies = $town instanceof Town ? FoundTown::of($town) : $found;
        $country = Country::query()->where('country_iso', self::CZECH)->first();

        return [
            'town_id' => ['value' => $town instanceof Town ? $town->id : $this->offers->town($found), 'label' => $lies->label()],
            'street_id' => ['value' => $street instanceof Street ? $street->id : $this->offers->street($name, $lies), 'label' => $street->street ?? $name],
            'street_number' => ['value' => $subject->streetNumber],
            ...$country instanceof Country ? ['country_id' => ['value' => $country->id, 'label' => CountryName::of($country)]] : [],
            'gps' => ['value' => null],
            'allow_invalid' => ['value' => false],
        ];
    }
}
