<?php

declare(strict_types=1);

namespace App\Services\Ruian;

use App\Domain\Addresses\Coordinates;
use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\HouseNumber;
use App\Services\ServiceUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

/** The Czech register of addresses (RÚIAN) at the geocoding service of ČÚZK. */
final class RuianClient
{
    /** The service answers parcels and streets too. */
    private const string ADDRESS = 'AdresniMisto';

    private const string WGS84 = '4326';

    /**
     * @return list<RuianAddress>
     *
     * @throws ServiceUnavailable
     */
    public function addresses(string $search): array
    {
        try {
            $candidates = Http::timeout(5)->retry(2, 200, throw: false)->acceptJson()
                ->get(Config::string('services.ruian.url'), ['f' => 'json', 'SingleLine' => $search, 'outSR' => self::WGS84])
                ->throw()
                ->json('candidates');
        } catch (ConnectionException|RequestException $exception) {
            throw new ServiceUnavailable('RÚIAN', $exception);
        }

        if (! is_array($candidates)) {
            throw new ServiceUnavailable('RÚIAN');
        }

        $found = [];

        foreach ($candidates as $candidate) {
            $address = data_get($candidate, 'attributes.Type') === self::ADDRESS ? $this->read($candidate) : null;

            if ($address instanceof RuianAddress) {
                $found[] = $address;
            }
        }

        return $found;
    }

    /**
     * The line is `Vinohradská 1409/12, Vinohrady, 12000 Praha 2`; the part of the town is left out where it has none,
     * and so is the street, as in `č.p. 12, 76323 Slopné`: then the town stands for it.
     */
    private function read(mixed $candidate): ?RuianAddress
    {
        $line = data_get($candidate, 'address');
        $parts = is_string($line) ? explode(', ', $line) : [];
        $first = array_shift($parts);
        $last = array_pop($parts);

        if ($first === null || $last === null || preg_match('/^(\d{5})\s+(.+)$/u', $last, $place) !== 1) {
            return null;
        }

        if (preg_match('/^(.*?)\s*((?:(?:č\.p\.|č\.ev\.|ev\.č\.)\s*)?\d\S*)$/u', $first, $house) !== 1) {
            return null;
        }

        return new RuianAddress(
            $house[1] === '' ? $place[2] : $house[1],
            HouseNumber::tidy($house[2]),
            new FoundTown($place[1], $place[2], $parts[0] ?? ''),
            $this->coordinates($candidate),
        );
    }

    private function coordinates(mixed $candidate): ?Coordinates
    {
        $latitude = data_get($candidate, 'location.y');
        $longitude = data_get($candidate, 'location.x');

        return is_numeric($latitude) && is_numeric($longitude) ? new Coordinates((float) $latitude, (float) $longitude) : null;
    }
}
