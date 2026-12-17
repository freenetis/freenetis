<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Translation;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Translation>
 */
class TranslationFactory extends Factory
{
    /** @var class-string<Translation> */
    protected $model = Translation::class;

    /** @var list<array{string, string}> */
    private const array TERMS = [
        ['Regular member', 'Řádný člen'],
        ['Applicant', 'Žadatel'],
        ['Former member', 'Bývalý člen'],
        ['Phone', 'Telefon'],
        ['router', 'router'],
        ['client', 'klient'],
        ['regular member fee', 'členský příspěvek'],
        ['entrance fee', 'vstupní příspěvek'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$original, $translated] = Czech::pick(self::TERMS);

        return [
            'original_term' => $original,
            'translated_term' => $translated,
            'lang' => 'cs',
        ];
    }
}
