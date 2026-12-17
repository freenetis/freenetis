<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Device;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /** @var class-string<Device> */
    protected $model = Device::class;

    /** @var array<int, string> what a device of each legacy type (`enum_types.id`) is called */
    private const array NAMES = [
        7 => 'PC',
        8 => 'Klient',
        9 => 'Router',
        10 => 'Switch',
        17 => 'Notebook',
        24 => 'Domácí AP',
        66 => 'AP',
    ];

    /** @var list<string> */
    private const array TRADE_NAMES = [
        'MikroTik hAP ac²', 'MikroTik RB951Ui-2HnD', 'Ubiquiti NanoStation M5', 'Ubiquiti LiteBeam 5AC',
        'TP-Link Archer C6', 'TP-Link TL-WR841N', 'MikroTik CRS326',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $type = Czech::pick(array_keys(self::NAMES));

        return [
            'type' => $type,
            'name' => self::NAMES[$type].' '.Czech::surname(),
            'trade_name' => Czech::pick(self::TRADE_NAMES),
            'login' => 'admin',
        ];
    }
}
