<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\SelfCancel;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /** @var class-string<Message> */
    protected $model = Message::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'self_cancel' => fake()->randomElement(SelfCancel::cases()),
            'name' => Str::limit(fake()->sentence(), 100, ''),
        ];
    }
}
