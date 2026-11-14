<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\ReminderState;
use App\Models\Ticket;
use App\Models\TicketsReminder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketsReminder>
 */
class TicketsReminderFactory extends Factory
{
    /** @var class-string<TicketsReminder> */
    protected $model = TicketsReminder::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'user_id' => User::factory(),
            'state' => fake()->randomElement(ReminderState::cases()),
        ];
    }
}
