<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Key;
use App\Models\Sequence;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
            'sequence_id' => Sequence::factory(),
            'sequence_number' => Str::limit(fake()->sentence(), 255, ''),
            'datetime' => fake()->dateTime(),
        ];
    }
}
