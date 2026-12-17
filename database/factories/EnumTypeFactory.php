<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EnumType;
use App\Models\EnumTypeName;
use Database\Factories\Support\Czech;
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
            'value' => Czech::pick(['PC', 'notebook', 'router', 'switch', 'tiskárna', 'kamera', 'televize', 'server']),
        ];
    }
}
