<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Models\UserDashboard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserDashboard>
 */
class UserDashboardFactory extends Factory
{
    /** @var class-string<UserDashboard> */
    protected $model = UserDashboard::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'layout' => ['v' => 1, 'widgets' => []],
        ];
    }
}
