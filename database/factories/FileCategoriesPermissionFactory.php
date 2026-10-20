<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\FileCategoriesPermission;
use App\Models\FileCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FileCategoriesPermission>
 */
class FileCategoriesPermissionFactory extends Factory
{
    /** @var class-string<FileCategoriesPermission> */
    protected $model = FileCategoriesPermission::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'file_category_id' => FileCategory::factory(),
            'aro_group_id' => fake()->numberBetween(1, 1000),
            'edit' => fake()->boolean(),
        ];
    }
}
