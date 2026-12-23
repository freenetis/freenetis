<?php

declare(strict_types=1);

namespace App\Domain\Addresses\Queries;

use App\Models\AddressPoint;

/** An address in one line, an archived one too: `Kratiny 73, 763 21 Slavičín`. */
final class AddressText
{
    /** @var array<int, string|null> */
    private array $known = [];

    public function of(int $point): ?string
    {
        return $this->known[$point] ??= $this->write(AddressPoint::withTrashed()->with(['street', 'town'])->find($point));
    }

    private function write(?AddressPoint $point): ?string
    {
        if (! $point instanceof AddressPoint) {
            return null;
        }

        $town = $point->town;
        $street = trim(($point->street->street ?? '').' '.$point->street_number);

        return implode(', ', array_filter([$street, trim(($town->zip_code ?? '').' '.($town->town ?? ''))]));
    }
}
