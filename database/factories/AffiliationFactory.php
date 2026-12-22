<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Affiliation;
use App\Models\Member;
use Database\Factories\Support\AnyOperator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Affiliation>
 */
class AffiliationFactory extends Factory
{
    /** @var class-string<Affiliation> */
    protected $model = Affiliation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'operator_id' => AnyOperator::id(...),
            'type' => 2,
            'registration' => true,
        ];
    }
}
