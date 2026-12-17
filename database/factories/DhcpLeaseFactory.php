<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Device;
use App\Models\DhcpLease;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DhcpLease>
 */
class DhcpLeaseFactory extends Factory
{
    /** @var class-string<DhcpLease> */
    protected $model = DhcpLease::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $start = Czech::faker()->dateTimeBetween('-2 days');

        return [
            'device_id' => Device::factory(),
            'ip_address' => Czech::ip(),
            'mac_address' => Czech::mac(),
            'hostname' => Czech::pick(['notebook-jana', 'pc-obyvak', 'android-a52', 'MikroTik', 'TL-WR841N', 'tiskarna', 'televize']),
            'start' => $start,
            'end' => (clone $start)->modify('+1 day'),
        ];
    }
}
