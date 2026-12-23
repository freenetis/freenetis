<?php

declare(strict_types=1);

namespace App\Http\Forms\Addresses;

use App\Domain\Addresses\AddressInput;
use App\Domain\Addresses\Coordinates;
use App\Domain\Addresses\CountryName;
use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\HouseNumber;
use App\Domain\Addresses\Queries\Places;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Span;
use App\Http\Forms\Schema\When;
use App\Models\AddressPoint;
use App\Models\Country;
use App\Models\Street;
use App\Models\Town;
use App\Rules\CompleteHouseNumber;
use App\Rules\CoordinatesText;
use App\Rules\StreetChoice;
use App\Rules\TownChoice;
use App\Support\Settings\Settings;
use Illuminate\Support\Facades\Gate;

/**
 * The fields of an address, the same in every form that takes one; the prefix tells two addresses of a form apart.
 * Legacy `Address_points_Controller` rules: a street and a complete number, unless the address is said to be
 * incomplete. One stored incomplete is not asked for more until it changes.
 */
final readonly class AddressFields
{
    /** @var list<string> */
    private const array PARTS = ['point_name', 'town_id', 'street_id', 'street_number', 'country_id', 'gps'];

    /**
     * @param  AddressPoint|null  $point  read by `withCoordinates()`
     * @param  AddressPoint|null  $beside  the other address of the form, whose values may be swapped into this one
     */
    public function __construct(
        private ?AddressPoint $point,
        private bool $mayBeIncomplete,
        private string $prefix = '',
        private ?When $visibleWhen = null,
        private ?AddressPoint $beside = null,
    ) {}

    /** @return list<Field> */
    public function fields(): array
    {
        $town = $this->name('town_id');
        $street = $this->name('street_id');
        $places = app(Places::class);
        $fields = [
            $this->field(Field::text($this->name('point_name')), 'point_name')->stored($this->point?->name)
                ->rules(['nullable', 'string', 'max:250'])->span(Span::Full),
            $this->field($this->addable(Field::select($town), 'towns', Town::class), 'town_id')->stored($this->point?->town_id)
                ->searchVia('towns', selected: $this->selectedTown())
                ->rules(['required', app(TownChoice::class)]),
            $this->complete($this->field($this->addable(Field::select($street), 'streets', Street::class), 'street_id')->stored($this->point?->street_id)
                ->searchVia('streets', ['town' => $town], $this->selectedStreet())
                ->rules(['nullable', new StreetChoice($places, $town, $this->storedStreets())]), ['required']),
            $this->complete($this->field(Field::text($this->name('street_number')), 'street_number')->stored($this->point?->street_number)
                ->rules(['nullable', 'string', 'max:50']), ['required', new CompleteHouseNumber]),
            $this->country(),
            $this->field(Field::coordinates($this->name('gps')), 'gps')->stored($this->storedCoordinates())
                ->deriveFrom('address-coordinates', [
                    'country' => $this->name('country_id'),
                    'town' => $town,
                    'street' => $street,
                    'number' => $this->name('street_number'),
                ])
                ->rules(['nullable', 'string', 'max:100', new CoordinatesText]),
        ];

        return $this->mayBeIncomplete
            ? [...$fields, $this->field(Field::checkbox($this->name('allow_invalid')), 'allow_invalid')
                ->stored($this->isStoredIncomplete())->rules(['boolean'])->span(Span::Full)]
            : $fields;
    }

    /**
     * Key of a value the search of addresses brings => the field it goes to.
     *
     * @return array<string, string>
     */
    public function fills(): array
    {
        $parts = $this->mayBeIncomplete ? [...self::PARTS, 'allow_invalid'] : self::PARTS;

        return array_combine($parts, array_map($this->name(...), $parts));
    }

    /**
     * The address among the values of a form, null where the form carried none.
     *
     * @param  array<string, mixed>  $values
     */
    public static function read(array $values, string $prefix = ''): ?AddressInput
    {
        $text = static function (string $part) use ($values, $prefix): ?string {
            $value = $values[$prefix.$part] ?? null;

            return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
        };
        $town = $text('town_id');

        return $town === null ? null : new AddressInput(
            (int) $text('country_id'),
            $town,
            $text('street_id'),
            $text('street_number'),
            Coordinates::parse((string) $text('gps')),
            array_key_exists($prefix.'point_name', $values) ? trim((string) $text('point_name')) : null,
        );
    }

    private function name(string $part): string
    {
        return $this->prefix.$part;
    }

    private function field(Field $field, string $part): Field
    {
        $field->texts("addresses.{$part}");

        return $this->visibleWhen instanceof When ? $field->visibleWhen($this->visibleWhen) : $field;
    }

    /** @param  class-string  $model */
    private function addable(Field $field, string $resource, string $model): Field
    {
        return Gate::allows('create', $model) ? $field->creatable($resource) : $field;
    }

    /** @param  list<mixed>  $rules */
    private function complete(Field $field, array $rules): Field
    {
        if ($this->mayBeIncomplete) {
            return $field->rulesWhen($rules, When::field($this->name('allow_invalid'))->notEquals(true));
        }

        return $field->rulesWhen($rules, $this->isStoredIncomplete() ? $this->changed() : When::field($this->name('town_id'))->empty(false));
    }

    private function changed(): When
    {
        return When::any(
            When::field($this->name('town_id'))->notEquals($this->point?->town_id),
            When::field($this->name('street_id'))->notEquals($this->point?->street_id),
            When::field($this->name('street_number'))->notEquals($this->point?->street_number),
            When::field($this->name('country_id'))->notEquals($this->point?->country_id),
            When::field($this->name('gps'))->notEquals($this->storedCoordinates()),
        );
    }

    private function country(): Field
    {
        $default = app(Settings::class)->string('default_country');
        $countries = Country::query()->where('enabled', true)
            ->orWhereIn('id', array_filter([$this->point?->country_id, $this->beside?->country_id]))
            ->get();
        $chosen = $this->point->country_id ?? $this->beside->country_id ?? $countries->firstWhere('id', (int) $default)->id ?? null;

        return $this->field(Field::select($this->name('country_id')), 'country_id')
            ->countries(CountryName::sort($countries))->stored($chosen)->default($chosen)
            ->rules(['required', 'in:'.$countries->pluck('id')->implode(',')]);
    }

    /** @return list<array{string, string}> the town and the street of both addresses */
    private function storedStreets(): array
    {
        $streets = [];

        foreach ([$this->point, $this->beside] as $point) {
            if ($point?->street_id !== null) {
                $streets[] = [(string) $point->town_id, (string) $point->street_id];
            }
        }

        return $streets;
    }

    private function isStoredIncomplete(): bool
    {
        return $this->point instanceof AddressPoint
            && ($this->point->street_id === null || ! HouseNumber::isComplete($this->point->street_number));
    }

    private function storedCoordinates(): ?string
    {
        return $this->point instanceof AddressPoint ? Coordinates::of($this->point)?->toText() : null;
    }

    /** @return array<int, string> */
    private function selectedTown(): array
    {
        $town = $this->point?->town;

        return $town instanceof Town ? [$town->id => FoundTown::of($town)->label()] : [];
    }

    /** @return array<int, string> */
    private function selectedStreet(): array
    {
        $street = $this->point?->street;

        return $street === null ? [] : [$street->id => $street->street];
    }
}
