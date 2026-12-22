<?php

declare(strict_types=1);

namespace App\Domain\Addresses\Queries;

use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\PlaceOffer;
use App\Models\Street;
use App\Models\Town;
use App\Support\Database\TextMatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** The towns and streets we know, and what a choice of one stands for. */
final readonly class Places
{
    private const int OFFERED = 50;

    public function __construct(private PlaceOffer $offers) {}

    /** Until the transaction ends, nobody else looks for a place and creates the one they miss. */
    public function lock(): void
    {
        DB::select("SELECT pg_advisory_xact_lock(hashtext('freenetis.places'))");
    }

    /** @return Collection<int, Town> */
    public function towns(string $search): Collection
    {
        $towns = Town::query();

        foreach ($this->words($search) as $word) {
            $towns->where(static function (Builder $any) use ($word): void {
                TextMatch::like($any, 'towns.town', $word);
                TextMatch::like($any, 'towns.quarter', $word, boolean: 'or');
                TextMatch::like($any, 'towns.zip_code', $word, 'start', 'or');
            });
        }

        return $towns->orderBy('town')->orderBy('quarter')->orderBy('id')->limit(self::OFFERED)->get();
    }

    /** @return Collection<int, Street> */
    public function streets(int $town, string $search): Collection
    {
        $streets = Street::query()->where('town_id', $town);

        foreach ($this->words($search) as $word) {
            TextMatch::like($streets, 'streets.street', $word);
        }

        return $streets->orderBy('street')->orderBy('id')->limit(self::OFFERED)->get();
    }

    /** What the value of a choice of a town stands for: a town of ours, or an offered one. */
    public function chosenTown(mixed $value): Town|FoundTown|null
    {
        return $this->isId($value) ? Town::query()->find((int) $value) : $this->offers->readTown($value);
    }

    /** The street of ours, or the name of an offered one, provided it lies in the town chosen. */
    public function chosenStreet(mixed $value, Town|FoundTown|null $town): Street|string|null
    {
        if (! $this->isId($value)) {
            return $this->offers->readStreet($value, $town);
        }

        // An offered town may have been created meanwhile with the street, by a form opened from the choice.
        if ($town instanceof FoundTown) {
            $town = $this->townLike($town);
        }

        return $town instanceof Town ? Street::query()->where('town_id', $town->id)->find((int) $value) : null;
    }

    /**
     * Our record of a town of the register. One the register gives no part may be kept under the name of the village
     * its street is called by, so that is looked for first.
     */
    public function townLike(FoundTown $found, string $street = ''): ?Town
    {
        $towns = Town::query()->where('zip_code', $found->zipCode)->where('town', $found->town)->orderBy('id')->get();
        $quarters = $found->quarter === $found->town ? [$street, $found->town, ''] : [$found->quarter];

        foreach ($quarters as $quarter) {
            $town = $towns->first(static fn (Town $town): bool => (string) $town->quarter === $quarter);

            if ($town instanceof Town) {
                return $town;
            }
        }

        return null;
    }

    public function hasTown(FoundTown $town): bool
    {
        return Town::query()->where('zip_code', $town->zipCode)
            ->whereRaw('lower(town) = lower(?)', [$town->town])
            ->whereRaw("lower(coalesce(nullif(quarter, ''), town)) = lower(?)", [$town->quarter])
            ->exists();
    }

    public function streetLike(Town $town, string $street): ?Street
    {
        return TextMatch::like(Street::query()->where('town_id', $town->id), 'streets.street', $street, 'whole')->orderBy('id')->first();
    }

    /** @phpstan-assert-if-true int|numeric-string $value */
    private function isId(mixed $value): bool
    {
        return is_int($value) || (is_string($value) && preg_match('/^\d{1,18}$/', $value) === 1);
    }

    /** @return list<string> */
    private function words(string $search): array
    {
        return preg_split('/[\s,]+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
