<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ApiAccount;
use App\Models\ApiAccountLog;
use App\Models\Enums\ApiRequestKind;
use Database\Factories\Support\Czech;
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
            'type' => Czech::pick(ApiRequestKind::cases()),
            'date' => Czech::faker()->dateTimeBetween('-3 months'),
        ];
    }
}
