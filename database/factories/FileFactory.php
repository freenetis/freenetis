<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\File;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<File>
 */
class FileFactory extends Factory
{
    /** @var class-string<File> */
    protected $model = File::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Str::limit(fake()->sentence(), 255, ''),
            'mime' => Str::limit(fake()->sentence(), 50, ''),
            'size' => fake()->numberBetween(1, 1000),
            'hash' => '\x'.bin2hex(random_bytes(20)),
            'path' => Str::limit(fake()->sentence(), 255, ''),
            'created' => fake()->dateTime(),
        ];
    }
}
