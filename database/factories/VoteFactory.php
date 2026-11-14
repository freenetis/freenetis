<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\VoteChoice;
use App\Models\Enums\VotedKind;
use App\Models\User;
use App\Models\Vote;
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
            'vote' => fake()->randomElement(VoteChoice::cases()),
            'user_id' => User::factory(),
            'type' => fake()->randomElement(VotedKind::cases()),
            'fk_id' => fake()->numberBetween(1, 1000),
            'aro_group_id' => fake()->numberBetween(1, 1000),
            'priority' => fake()->numberBetween(1, 1000),
            'comment' => fake()->paragraph(),
        ];
    }
}
