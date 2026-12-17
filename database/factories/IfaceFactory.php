<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Device;
use App\Models\Iface;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Iface>
 */
class IfaceFactory extends Factory
{
    /** @var class-string<Iface> */
    protected $model = Iface::class;

    /** @var array<int, string> the name an interface of each legacy type (`Iface_Model::TYPE_*`) usually has */
    private const array NAMES = [
        1 => 'wlan0',
        2 => 'eth0',
        3 => 'port 1',
        4 => 'bridge1',
        5 => 'vlan10',
        6 => 'lo',
        7 => 'wlan0-vap1',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $type = Czech::pick(array_keys(self::NAMES));

        return [
            'type' => $type,
            'device_id' => Device::factory(),
            'name' => self::NAMES[$type],
            'mac' => Czech::mac(),
        ];
    }
}
