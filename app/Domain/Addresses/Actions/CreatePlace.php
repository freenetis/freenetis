<?php

declare(strict_types=1);

namespace App\Domain\Addresses\Actions;

use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\Queries\Places;
use App\Models\Street;
use App\Models\Town;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** A town or a street of the dictionaries all tenants share: the one we have, or a new one. */
final readonly class CreatePlace
{
    public function __construct(private Places $places) {}

    public function town(FoundTown $town): Town
    {
        return DB::transaction(function () use ($town): Town {
            $this->places->lock();

            return $this->places->townLike($town)
                ?? Town::query()->create(['zip_code' => $town->zipCode, 'town' => $town->town, 'quarter' => $town->quarter]);
        });
    }

    public function street(Town $town, string $street): Street
    {
        return DB::transaction(function () use ($town, $street): Street {
            $this->places->lock();

            return $this->places->streetLike($town, $street)
                ?? Street::query()->create(['town_id' => $town->id, 'street' => $street]);
        });
    }

    /** @param  mixed  $choice  the value of a choice of a town, which may be an offered one not created yet */
    public function streetIn(mixed $choice, string $street): Street
    {
        return DB::transaction(function () use ($choice, $street): Street {
            $town = $this->places->chosenTown($choice) ?? throw new InvalidArgumentException('The street names no town.');

            return $this->street($town instanceof FoundTown ? $this->town($town) : $town, $street);
        });
    }
}
