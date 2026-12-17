<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\ApprovalState;
use App\Models\Job;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    /** @var class-string<Job> */
    protected $model = Job::class;

    /** @var list<string> */
    private const array DESCRIPTIONS = [
        'Montáž antény a natažení kabelu do bytu',
        'Výměna routeru u člena',
        'Oprava AP po bouřce',
        'Konfigurace switche v rozvaděči',
        'Zaměření signálu pro novou přípojku',
        'Svaření optického vlákna',
        'Úklid a přeznačení rozvaděče',
        'Výměna záložního zdroje',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'state' => Czech::pick(ApprovalState::cases()),
            'user_id' => User::factory(),
            'description' => Czech::pick(self::DESCRIPTIONS),
            'date' => Czech::faker()->dateTimeBetween('-6 months')->format('Y-m-d'),
            'hours' => Czech::pick([0.5, 1, 1.5, 2, 3, 4, 6]),
            'km' => Czech::pick([0, 0, 6, 12, 18, 30]),
            'suggest_amount' => Czech::pick([150, 300, 450, 600, 900, 1200]),
        ];
    }
}
