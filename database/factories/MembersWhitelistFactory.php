<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Member;
use App\Models\MembersWhitelist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembersWhitelist>
 */
class MembersWhitelistFactory extends Factory
{
    /** @var class-string<MembersWhitelist> */
    protected $model = MembersWhitelist::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'permanent' => fake()->boolean(),
            'until' => fake()->date(),
        ];
    }
}
