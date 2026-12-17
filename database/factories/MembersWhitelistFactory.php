<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Member;
use App\Models\MembersWhitelist;
use Database\Factories\Support\Czech;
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
        $since = Czech::faker()->dateTimeBetween('-1 year', '-1 week');

        return [
            'member_id' => Member::factory(),
            'permanent' => Czech::faker()->boolean(),
            'since' => $since->format('Y-m-d'),
            'until' => (clone $since)->modify('+1 year')->format('Y-m-d'),
            'comment' => Czech::pick(['Splátkový kalendář', 'Správce uzlu', 'Dohoda s kanceláří', 'Čeká se na dotaci']),
        ];
    }
}
