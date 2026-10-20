<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AddressPoint;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
            'registration' => fake()->boolean(),
            'name' => Str::limit(fake()->sentence(), 100, ''),
            'address_point_id' => AddressPoint::factory(),
            'locked' => fake()->boolean(),
            'notification_by_redirection' => fake()->boolean(),
            'notification_by_email' => fake()->boolean(),
            'notification_by_sms' => fake()->boolean(),
        ];
    }
}
