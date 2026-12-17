<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\LogQueueSeverity;
use App\Models\Enums\LogQueueState;
use App\Models\LogQueue;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LogQueue>
 */
class LogQueueFactory extends Factory
{
    /** @var class-string<LogQueue> */
    protected $model = LogQueue::class;

    /** @var list<string> */
    private const array DESCRIPTIONS = [
        'Stažení výpisu z banky selhalo: vypršel časový limit.',
        'Nepodařilo se odeslat e-mail: server odmítl spojení.',
        'Zálohování zařízení selhalo.',
        'Brána SMS neodpovídá.',
        'Import výpisu: platba s neznámým variabilním symbolem.',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => Czech::pick(LogQueueSeverity::cases()),
            'state' => Czech::pick(LogQueueState::cases()),
            'created_at' => Czech::faker()->dateTimeBetween('-1 month'),
            'description' => Czech::pick(self::DESCRIPTIONS),
        ];
    }
}
