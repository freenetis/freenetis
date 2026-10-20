<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EnumType;
use App\Models\EnumTypeName;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnumType>
 */
class EnumTypeFactory extends Factory
{
    /** @var class-string<EnumType> */
    protected $model = EnumType::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type_id' => EnumTypeName::factory(),
        ];
    }
}
