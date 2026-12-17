<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\ApprovalState;
use App\Models\Enums\RequestKind;
use App\Models\Request;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Request>
 */
class RequestFactory extends Factory
{
    /** @var class-string<Request> */
    protected $model = Request::class;

    /** @var list<string> */
    private const array DESCRIPTIONS = [
        'Nákup dvou antén pro spoj na vodojem',
        'Příspěvek na pronájem střechy',
        'Záložní zdroj do serverovny',
        'Svářečka optických vláken',
        'Školení techniků',
        'Nový switch do rozvaděče na Nádražní',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => Czech::pick(RequestKind::cases()),
            'user_id' => User::factory(),
            'description' => Czech::pick(self::DESCRIPTIONS),
            'suggest_amount' => Czech::pick([500, 1200, 2500, 4800, 9000, 15000]),
            'date' => Czech::faker()->dateTimeBetween('-6 months')->format('Y-m-d'),
            'state' => Czech::pick(ApprovalState::cases()),
        ];
    }
}
