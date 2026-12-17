<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DnsRecord;
use App\Models\DnsZone;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DnsRecord>
 */
class DnsRecordFactory extends Factory
{
    /** @var class-string<DnsRecord> */
    protected $model = DnsRecord::class;

    /** @var list<array{string, string, string, string}> name, type, value, parameter */
    private const array RECORDS = [
        ['www', 'A', '10.64.0.10', ''],
        ['mail', 'A', '10.64.0.11', ''],
        ['@', 'MX', 'mail', '10'],
        ['ftp', 'CNAME', 'www', ''],
        ['@', 'TXT', 'v=spf1 mx -all', ''],
        ['ns1', 'A', '10.64.0.2', ''],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$name, $type, $value, $param] = Czech::pick(self::RECORDS);

        return [
            'dns_zone_id' => DnsZone::factory(),
            'name' => $name,
            'ttl' => '3600',
            'type' => $type,
            'value' => $value,
            'param' => $param,
        ];
    }
}
