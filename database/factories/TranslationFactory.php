<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Translation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Translation>
 */
class TranslationFactory extends Factory
{
    /** @var class-string<Translation> */
    protected $model = Translation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'original_term' => Str::limit(fake()->sentence(), 254, ''),
            'translated_term' => Str::limit(fake()->sentence(), 254, ''),
            'lang' => Str::limit(fake()->sentence(), 50, ''),
        ];
    }
}
