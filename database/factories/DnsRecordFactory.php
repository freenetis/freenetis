<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DnsRecord>
 */
class DnsRecordFactory extends Factory
{
    /** @var class-string<DnsRecord> */
    protected $model = DnsRecord::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'dns_zone_id' => DnsZone::factory(),
            'name' => Str::limit(fake()->sentence(), 255, ''),
            'ttl' => Str::limit(fake()->sentence(), 30, ''),
            'type' => Str::limit(fake()->sentence(), 10, ''),
            'value' => fake()->paragraph(),
            'param' => Str::limit(fake()->sentence(), 30, ''),
        ];
    }
}
