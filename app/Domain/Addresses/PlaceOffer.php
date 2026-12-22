<?php

declare(strict_types=1);

namespace App\Domain\Addresses;

use App\Models\Town;
use Illuminate\Contracts\Config\Repository;

/**
 * A town or a street of the register of addresses that is not among ours yet. It travels to the form and back signed,
 * as the value of the choice, and is created only once the form is saved; so the dictionaries all tenants share take
 * no text a reader made up.
 */
final readonly class PlaceOffer
{
    private const string PREFIX = 'new.';

    private string $key;

    public function __construct(Repository $config)
    {
        $key = $config->get('app.key');
        $this->key = hash_hmac('sha256', 'place-offer', is_string($key) ? $key : '');
    }

    public function town(FoundTown $town): string
    {
        return $this->signed(['town' => [$town->zipCode, $town->town, $town->quarter]]);
    }

    public function street(string $street, FoundTown $town): string
    {
        return $this->signed(['street' => $street, 'town' => [$town->zipCode, $town->town, $town->quarter]]);
    }

    /** Null for what is not an offer of a town. */
    public function readTown(mixed $value): ?FoundTown
    {
        $read = $this->read($value);

        return $read === null || isset($read['street']) ? null : $this->townOf($read);
    }

    /** The name of the offered street, provided it lies in the town chosen; null otherwise. */
    public function readStreet(mixed $value, Town|FoundTown|null $town): ?string
    {
        $read = $this->read($value);
        $offered = $read === null ? null : $this->townOf($read);
        $street = $read['street'] ?? null;

        if (! is_string($street) || ! $offered instanceof FoundTown || $town === null) {
            return null;
        }

        $chosen = $town instanceof Town ? FoundTown::of($town) : $town;

        return $offered->isSameAs($chosen) ? $street : null;
    }

    /** @param  array<string, mixed>  $payload */
    private function signed(array $payload): string
    {
        $body = rtrim(strtr(base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');

        return self::PREFIX.$body.'.'.$this->signature($body);
    }

    /** @return array<array-key, mixed>|null */
    private function read(mixed $value): ?array
    {
        if (! is_string($value) || ! str_starts_with($value, self::PREFIX)) {
            return null;
        }

        [$body, $signature] = array_pad(explode('.', substr($value, strlen(self::PREFIX)), 2), 2, '');

        if (! hash_equals($this->signature($body), $signature)) {
            return null;
        }

        $read = json_decode((string) base64_decode(strtr($body, '-_', '+/'), true), true);

        return is_array($read) ? $read : null;
    }

    private function signature(string $body): string
    {
        return substr(hash_hmac('sha256', $body, $this->key), 0, 32);
    }

    /** @param  array<array-key, mixed>  $read */
    private function townOf(array $read): ?FoundTown
    {
        $town = $read['town'] ?? null;

        return is_array($town) && is_string($town[0] ?? null) && is_string($town[1] ?? null) && is_string($town[2] ?? null)
            ? new FoundTown($town[0], $town[1], $town[2])
            : null;
    }
}
