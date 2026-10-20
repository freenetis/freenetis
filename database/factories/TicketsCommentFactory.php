<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\TicketsComment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketsComment>
 */
class TicketsCommentFactory extends Factory
{
    /** @var class-string<TicketsComment> */
    protected $model = TicketsComment::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'comment' => fake()->paragraph(),
        ];
    }
}
