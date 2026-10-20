<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AddressPoint;
use App\Models\Member;
use App\Models\MembersDomicile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembersDomicile>
 */
class MembersDomicileFactory extends Factory
{
    /** @var class-string<MembersDomicile> */
    protected $model = MembersDomicile::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'address_point_id' => AddressPoint::factory(),
        ];
    }
}
