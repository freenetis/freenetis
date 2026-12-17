<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\JobReportPayment;
use App\Models\Enums\JobReportState;
use App\Models\JobReport;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobReport>
 */
class JobReportFactory extends Factory
{
    /** @var class-string<JobReport> */
    protected $model = JobReport::class;

    /** @var list<string> */
    private const array DESCRIPTIONS = [
        'Výkaz práce za říjen',
        'Výkaz práce za listopad',
        'Rozšíření optiky v ulici Mladotická',
        'Servisní výjezdy k členům',
        'Údržba páteřních spojů',
        'Stavba nového uzlu na vodojemu',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'state' => Czech::pick(JobReportState::cases()),
            'payment_type' => Czech::pick(JobReportPayment::cases()),
            'user_id' => User::factory(),
            'description' => Czech::pick(self::DESCRIPTIONS),
            'price_per_hour' => Czech::pick([150, 180, 200, 250]),
            'price_per_km' => Czech::pick([5, 6, 7]),
        ];
    }
}
