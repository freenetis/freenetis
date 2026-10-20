<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Message;
use App\Models\MessagesAutomaticalActivation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessagesAutomaticalActivation>
 */
class MessagesAutomaticalActivationFactory extends Factory
{
    /** @var class-string<MessagesAutomaticalActivation> */
    protected $model = MessagesAutomaticalActivation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'message_id' => Message::factory(),
            'type' => fake()->numberBetween(1, 1000),
            'redirection_enabled' => fake()->boolean(),
            'email_enabled' => fake()->boolean(),
            'sms_enabled' => fake()->boolean(),
        ];
    }
}
