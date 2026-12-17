<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\FileCategoryKind;
use App\Models\FileCategory;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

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
            'name' => Czech::pick(['Smlouvy', 'Skeny smluv', 'Fotky zařízení', 'Přílohy tiketů', 'Přílohy e-mailů', 'Zápisy ze schůzí']),
            'type' => Czech::pick(FileCategoryKind::cases()),
        ];
    }
}
