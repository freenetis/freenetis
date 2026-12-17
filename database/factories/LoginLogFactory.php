<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LoginLog;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoginLog>
 */
class LoginLogFactory extends Factory
{
    /** @var class-string<LoginLog> */
    protected $model = LoginLog::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'time' => Czech::faker()->dateTimeBetween('-1 month'),
            'IP_address' => Czech::ip(),
        ];
    }
}
