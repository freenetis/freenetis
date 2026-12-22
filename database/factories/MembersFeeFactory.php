<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Affiliation;
use App\Models\Fee;
use App\Models\MembersFee;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembersFee>
 */
class MembersFeeFactory extends Factory
{
    /** @var class-string<MembersFee> */
    protected $model = MembersFee::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $from = Czech::faker()->dateTimeBetween('-3 years', '-1 month');

        return [
            'fee_id' => Fee::factory(),
            'affiliation_id' => Affiliation::factory(),
            'activation_date' => $from->format('Y-m-d'),
            'deactivation_date' => (clone $from)->modify('+5 years')->format('Y-m-d'),
            'comment' => Czech::pick(['Běžný tarif', 'Sleva pro důchodce', 'Dvě přípojky v domě', 'Sleva za správu uzlu', 'Dočasně snížený příspěvek']),
        ];
    }
}
