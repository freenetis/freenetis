<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DnsZone;
use App\Models\IpAddress;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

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
        $zone = Czech::pick(['freenet.example', 'sit-vlara.example', 'clenove.example', 'spolek.example']);

        return [
            'zone' => $zone,
            'fqdn' => 'ns1.'.$zone,
            'ttl' => '3600',
            'nameserver' => 'ns1.'.$zone,
            'email' => 'hostmaster@'.$zone,
            'sn' => now()->format('Ymd').'01',
            'refresh' => '10800',
            'retry' => '3600',
            'expire' => '604800',
            'nx' => '3600',
            'ip_address_id' => IpAddress::factory(),
        ];
    }
}
