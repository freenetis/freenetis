<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\VoteChoice;
use App\Models\Enums\VotedKind;
use App\Models\User;
use App\Models\Vote;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vote>
 */
class VoteFactory extends Factory
{
    /** @var class-string<Vote> */
    protected $model = Vote::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'vote' => Czech::pick(VoteChoice::cases()),
            'user_id' => User::factory(),
            'type' => Czech::pick(VotedKind::cases()),
            'fk_id' => Czech::faker()->numberBetween(1, 1000),
            'aro_group_id' => Czech::faker()->numberBetween(1, 40),
            'priority' => Czech::faker()->numberBetween(1, 5),
            'time' => Czech::faker()->dateTimeBetween('-3 months'),
            'comment' => Czech::pick(['Souhlasím.', 'Bez připomínek.', 'Cena mi přijde vysoká.', 'Odpovídá odvedené práci.', 'Prosím doplnit počet hodin.']),
        ];
    }
}
