<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /** @var class-string<Ticket> */
    protected $model = Ticket::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => fake()->numberBetween(1, 1000),
            'name' => Str::limit(fake()->sentence(), 100, ''),
            'email' => Str::limit(fake()->sentence(), 100, ''),
            'comment' => fake()->paragraph(),
            'state' => fake()->numberBetween(1, 1000),
            'priority' => fake()->numberBetween(1, 1000),
            'create_date' => fake()->dateTime(),
        ];
    }
}
