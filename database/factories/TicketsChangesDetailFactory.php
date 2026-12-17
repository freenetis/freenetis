<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TicketsChange;
use App\Models\TicketsChangesDetail;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketsChangesDetail>
 */
class TicketsChangesDetailFactory extends Factory
{
    /** @var class-string<TicketsChangesDetail> */
    protected $model = TicketsChangesDetail::class;

    /** @var list<array{string, string, string}> attribute, old and new value as the legacy app logs them */
    private const array CHANGES = [
        ['state', '1', '2'],
        ['state', '3', '4'],
        ['priority', '1', '2'],
        ['duration', '02:00', '01:00'],
        ['planned_date_start', '', '2026-11-12'],
        ['phone', '', '777123456'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$attribute, $old, $new] = Czech::pick(self::CHANGES);

        return [
            'tickets_change_id' => TicketsChange::factory(),
            'attribute' => $attribute,
            'old_value' => $old,
            'new_value' => $new,
        ];
    }
}
