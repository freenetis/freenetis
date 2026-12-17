<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\KeyBorrowing;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KeyBorrowing>
 */
class KeyBorrowingFactory extends Factory
{
    /** @var class-string<KeyBorrowing> */
    protected $model = KeyBorrowing::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'note' => Czech::pick(['Montáž antény na střeše.', 'Servis rozvaděče.', 'Výměna zdroje.', 'Revize elektroinstalace.', 'Přepojení nového člena.']),
        ];
    }
}
