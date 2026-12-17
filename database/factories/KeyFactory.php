<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Key;
use App\Models\Sequence;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Key>
 */
class KeyFactory extends Factory
{
    /** @var class-string<Key> */
    protected $model = Key::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Klíč '.Czech::site().' '.Czech::faker()->unique()->numberBetween(1, 9999),
            'sequence_id' => Sequence::factory(),
            'sequence_number' => Czech::faker()->numerify('###'),
        ];
    }
}
