<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Affiliation;
use App\Models\MembershipInterrupt;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipInterrupt>
 */
class MembershipInterruptFactory extends Factory
{
    /** @var class-string<MembershipInterrupt> */
    protected $model = MembershipInterrupt::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'affiliation_id' => Affiliation::factory(),
            'end_after_interrupt_end' => 0,
            'comment' => Czech::pick(['Pobyt v zahraničí', 'Rekonstrukce domu', 'Dlouhodobá nemoc', 'Sezónní pobyt']),
        ];
    }
}
