<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\ActivityRule;
use App\Models\Message;
use App\Models\MessagesAutomaticalActivation;
use Database\Factories\Support\Czech;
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
            'type' => Czech::pick(ActivityRule::cases()),
        ];
    }
}
