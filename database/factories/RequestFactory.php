<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\ApprovalState;
use App\Models\Enums\RequestKind;
use App\Models\Request;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Request>
 */
class RequestFactory extends Factory
{
    /** @var class-string<Request> */
    protected $model = Request::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(RequestKind::cases()),
            'user_id' => User::factory(),
            'suggest_amount' => fake()->randomFloat(2, 0, 10000),
            'date' => fake()->date(),
            'state' => fake()->randomElement(ApprovalState::cases()),
        ];
    }
}
