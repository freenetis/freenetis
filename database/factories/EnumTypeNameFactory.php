<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EnumTypeName;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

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
            'type_name' => Czech::pick(['Member types', 'Device types', 'Contact types', 'Fees types', 'Ticket types', 'Media']),
        ];
    }
}
