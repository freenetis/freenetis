<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EmailQueue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EmailQueue>
 */
class EmailQueueFactory extends Factory
{
    /** @var class-string<EmailQueue> */
    protected $model = EmailQueue::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'from' => Str::limit(fake()->sentence(), 255, ''),
            'to' => Str::limit(fake()->sentence(), 255, ''),
            'subject' => Str::limit(fake()->sentence(), 255, ''),
            'body' => fake()->paragraph(),
            'state' => fake()->numberBetween(1, 1000),
            'access_time' => fake()->dateTime(),
            'hash' => Str::limit(fake()->sentence(), 50, ''),
        ];
    }
}
