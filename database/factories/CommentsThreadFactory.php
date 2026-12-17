<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CommentsThread;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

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
            'type' => Czech::pick(['account', 'connection_request', 'job', 'log_queue', 'request']),
        ];
    }
}
