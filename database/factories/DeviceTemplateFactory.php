<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DeviceTemplate;
use App\Models\EnumType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DeviceTemplate>
 */
class DeviceTemplateFactory extends Factory
{
    /** @var class-string<DeviceTemplate> */
    protected $model = DeviceTemplate::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enum_type_id' => EnumType::factory(),
            'name' => Str::limit(fake()->sentence(), 80, ''),
            'values' => [],
            'default' => fake()->boolean(),
        ];
    }
}
