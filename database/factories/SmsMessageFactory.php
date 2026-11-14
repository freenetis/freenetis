<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\SmsDirection;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SmsMessage>
 */
class SmsMessageFactory extends Factory
{
    /** @var class-string<SmsMessage> */
    protected $model = SmsMessage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'text' => Str::limit(fake()->sentence(), 800, ''),
            'sender' => Str::limit(fake()->sentence(), 14, ''),
            'receiver' => Str::limit(fake()->sentence(), 14, ''),
            'driver' => fake()->numberBetween(1, 1000),
            'type' => fake()->randomElement(SmsDirection::cases()),
            'state' => fake()->numberBetween(1, 1000),
        ];
    }
}
