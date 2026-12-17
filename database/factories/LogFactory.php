<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\LogAction;
use App\Models\Log;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Log>
 */
class LogFactory extends Factory
{
    /** @var class-string<Log> */
    protected $model = Log::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'action' => Czech::pick(LogAction::cases()),
            'table_name' => Czech::pick(['members', 'users', 'devices', 'ifaces', 'ip_addresses', 'tickets', 'transfers']),
            'object_id' => Czech::faker()->numberBetween(1, 1000),
            'user_id' => User::factory(),
            'time' => Czech::faker()->dateTimeBetween('-1 month'),
        ];
    }
}
