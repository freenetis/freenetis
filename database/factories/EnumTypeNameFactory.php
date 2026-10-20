<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EnumTypeName;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EnumTypeName>
 */
class EnumTypeNameFactory extends Factory
{
    /** @var class-string<EnumTypeName> */
    protected $model = EnumTypeName::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type_name' => Str::limit(fake()->sentence(), 255, ''),
        ];
    }
}
