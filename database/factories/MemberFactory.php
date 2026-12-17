<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AddressPoint;
use App\Models\Member;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /** @var class-string<Member> */
    protected $model = Member::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'registration' => Czech::faker()->boolean(),
            'name' => Czech::faker()->boolean(8) ? Czech::company() : Czech::fullName(),
            'address_point_id' => AddressPoint::factory(),
        ];
    }
}
