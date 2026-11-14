<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\FileCategoryKind;
use App\Models\FileCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FileCategory>
 */
class FileCategoryFactory extends Factory
{
    /** @var class-string<FileCategory> */
    protected $model = FileCategory::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Str::limit(fake()->sentence(), 255, ''),
            'type' => fake()->randomElement(FileCategoryKind::cases()),
        ];
    }
}
