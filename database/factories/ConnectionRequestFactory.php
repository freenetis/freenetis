<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ConnectionRequest;
use App\Models\Enums\ConnectionRequestState;
use App\Models\Member;
use App\Models\Subnet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConnectionRequest>
 */
class ConnectionRequestFactory extends Factory
{
    /** @var class-string<ConnectionRequest> */
    protected $model = ConnectionRequest::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'state' => fake()->randomElement(ConnectionRequestState::cases()),
            'member_id' => Member::factory(),
            'ip_address' => fake()->ipv4(),
            'subnet_id' => Subnet::factory(),
            'mac_address' => fake()->macAddress(),
        ];
    }
}
