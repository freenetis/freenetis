<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\TicketsChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketsChange>
 */
class TicketsChangeFactory extends Factory
{
    /** @var class-string<TicketsChange> */
    protected $model = TicketsChange::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'create_date' => fake()->dateTime(),
        ];
    }
}
