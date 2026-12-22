<?php

declare(strict_types=1);

namespace App\Services\Nominatim;

use App\Domain\Addresses\Coordinates;
use App\Services\ServiceUnavailable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

/**
 * Where an address lies, from OpenStreetMap. It is told the address and the name of this program, not who asks. Its
 * rules allow one question a second to the whole installation, and ask that answers be kept.
 */
final class NominatimClient
{
    private const int WAITS_SECONDS = 2;

    /** @throws ServiceUnavailable */
    public function locate(string $address): ?Coordinates
    {
        $places = Cache::remember('nominatim:'.hash('sha256', $address), now()->addWeek(), fn (): array => $this->ask($address));

        $latitude = data_get($places, '0.lat');
        $longitude = data_get($places, '0.lon');

        return is_numeric($latitude) && is_numeric($longitude) ? new Coordinates((float) $latitude, (float) $longitude) : null;
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws ServiceUnavailable
     */
    private function ask(string $address): array
    {
        try {
            // Never released: it runs out after the second one question may take.
            Cache::lock('nominatim', 1)->block(self::WAITS_SECONDS);

            $places = Http::timeout(3)->retry(2, 1000, throw: false)->withUserAgent('FreenetIS')->acceptJson()
                ->get(Config::string('services.nominatim.url'), ['q' => $address, 'format' => 'json', 'limit' => 1])
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException|LockTimeoutException $exception) {
            throw new ServiceUnavailable('Nominatim', $exception);
        }

        return is_array($places) ? $places : throw new ServiceUnavailable('Nominatim');
    }
}
