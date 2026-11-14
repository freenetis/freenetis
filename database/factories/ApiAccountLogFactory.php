<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ApiAccount;
use App\Models\ApiAccountLog;
use App\Models\Enums\ApiRequestKind;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApiAccountLog>
 */
class ApiAccountLogFactory extends Factory
{
    /** @var class-string<ApiAccountLog> */
    protected $model = ApiAccountLog::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'api_account_id' => ApiAccount::factory(),
            'type' => fake()->randomElement(ApiRequestKind::cases()),
        ];
    }
}
