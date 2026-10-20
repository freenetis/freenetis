<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TicketsChange;
use App\Models\TicketsChangesDetail;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TicketsChangesDetail>
 */
class TicketsChangesDetailFactory extends Factory
{
    /** @var class-string<TicketsChangesDetail> */
    protected $model = TicketsChangesDetail::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tickets_change_id' => TicketsChange::factory(),
            'attribute' => Str::limit(fake()->sentence(), 50, ''),
            'old_value' => fake()->paragraph(),
            'new_value' => fake()->paragraph(),
        ];
    }
}
