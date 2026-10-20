<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\KeyBorrowing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KeyBorrowing>
 */
class KeyBorrowingFactory extends Factory
{
    /** @var class-string<KeyBorrowing> */
    protected $model = KeyBorrowing::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'note' => fake()->paragraph(),
            'borrow_datetime' => fake()->dateTime(),
        ];
    }
}
