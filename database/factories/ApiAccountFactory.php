<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ApiAccount;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApiAccount>
 */
class ApiAccountFactory extends Factory
{
    /** @var class-string<ApiAccount> */
    protected $model = ApiAccount::class;

    /** @var list<string> comma separated, as the legacy form stores them */
    private const array PATHS = ['/members/**', '/members/**,/users/**', '/devices/**,/subnets/**', '/**'];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'username' => Czech::faker()->unique()->userName(),
            'token' => Str::upper(Str::random(32)),
            'allowed_paths' => Czech::pick(self::PATHS),
        ];
    }
}
