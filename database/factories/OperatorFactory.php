<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Member;
use App\Models\Operator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Operator>
 */
class OperatorFactory extends Factory
{
    /** @var class-string<Operator> */
    protected $model = Operator::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'founded_on' => '2005-03-01',
        ];
    }
}
