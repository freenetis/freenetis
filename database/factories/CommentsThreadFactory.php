<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CommentsThread;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CommentsThread>
 */
class CommentsThreadFactory extends Factory
{
    /** @var class-string<CommentsThread> */
    protected $model = CommentsThread::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => Str::limit(fake()->sentence(), 255, ''),
        ];
    }
}
