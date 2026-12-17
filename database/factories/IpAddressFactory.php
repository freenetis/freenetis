<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\IpAddress;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IpAddress>
 */
class IpAddressFactory extends Factory
{
    /** @var class-string<IpAddress> */
    protected $model = IpAddress::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ip_address' => Czech::ip(),
        ];
    }
}
