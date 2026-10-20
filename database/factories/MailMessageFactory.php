<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MailMessage>
 */
class MailMessageFactory extends Factory
{
    /** @var class-string<MailMessage> */
    protected $model = MailMessage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'from_id' => User::factory(),
            'to_id' => User::factory(),
            'subject' => Str::limit(fake()->sentence(), 150, ''),
            'body' => fake()->paragraph(),
            'readed' => fake()->boolean(),
            'from_deleted' => fake()->boolean(),
            'to_deleted' => fake()->boolean(),
        ];
    }
}
