<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ConnectionRequest;
use App\Models\Enums\ConnectionRequestState;
use App\Models\Member;
use App\Models\Subnet;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConnectionRequest>
 */
class ConnectionRequestFactory extends Factory
{
    /** @var class-string<ConnectionRequest> */
    protected $model = ConnectionRequest::class;

    /** @var list<string> */
    private const array COMMENTS = [
        'Nový notebook dcery.',
        'Vyměnil jsem router za nový, prosím o zapsání.',
        'Televize v obýváku.',
        'Druhý počítač v domácnosti.',
        'Herní konzole.',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'state' => Czech::pick(ConnectionRequestState::cases()),
            'member_id' => Member::factory(),
            'ip_address' => Czech::ip(),
            'subnet_id' => Subnet::factory(),
            'mac_address' => Czech::mac(),
            'comment' => Czech::pick(self::COMMENTS),
        ];
    }
}
