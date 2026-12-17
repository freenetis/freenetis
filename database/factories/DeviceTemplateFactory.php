<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DeviceTemplate;
use App\Models\EnumType;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceTemplate>
 */
class DeviceTemplateFactory extends Factory
{
    /** @var class-string<DeviceTemplate> */
    protected $model = DeviceTemplate::class;

    /** @var list<string> */
    private const array NAMES = [
        'MikroTik RB951Ui-2HnD', 'Ubiquiti NanoStation M5', 'Ubiquiti LiteBeam 5AC', 'TP-Link TL-WR841N', 'MikroTik CRS326',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enum_type_id' => EnumType::factory(),
            'name' => Czech::pick(self::NAMES),
            'values' => [],
        ];
    }
}
