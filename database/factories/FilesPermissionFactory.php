<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\File;
use App\Models\FilesPermission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FilesPermission>
 */
class FilesPermissionFactory extends Factory
{
    /** @var class-string<FilesPermission> */
    protected $model = FilesPermission::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'file_id' => File::factory(),
            'aro_group_id' => fake()->numberBetween(1, 1000),
            'edit' => fake()->numberBetween(1, 1000),
        ];
    }
}
