<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DnsZone;
use App\Models\IpAddress;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DnsZone>
 */
class DnsZoneFactory extends Factory
{
    /** @var class-string<DnsZone> */
    protected $model = DnsZone::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'zone' => Str::limit(fake()->sentence(), 255, ''),
            'fqdn' => Str::limit(fake()->sentence(), 255, ''),
            'ttl' => Str::limit(fake()->sentence(), 30, ''),
            'sn' => Str::limit(fake()->sentence(), 12, ''),
            'refresh' => Str::limit(fake()->sentence(), 30, ''),
            'retry' => Str::limit(fake()->sentence(), 30, ''),
            'expire' => Str::limit(fake()->sentence(), 30, ''),
            'nx' => Str::limit(fake()->sentence(), 30, ''),
            'ip_address_id' => IpAddress::factory(),
        ];
    }
}
