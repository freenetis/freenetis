<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Affiliation;
use App\Models\MembershipTransfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipTransfer>
 */
class MembershipTransferFactory extends Factory
{
    /** @var class-string<MembershipTransfer> */
    protected $model = MembershipTransfer::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'from_affiliation_id' => Affiliation::factory(),
            'to_affiliation_id' => Affiliation::factory(),
        ];
    }
}
