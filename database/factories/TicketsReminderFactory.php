<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\ReminderState;
use App\Models\Ticket;
use App\Models\TicketsReminder;
use App\Models\User;
use Database\Factories\Support\Czech;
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
            'minutes' => 0,
            'hours' => Czech::pick([0, 2, 4]),
            'days' => Czech::pick([0, 1, 1, 3]),
            'state' => Czech::pick(ReminderState::cases()),
        ];
    }
}
