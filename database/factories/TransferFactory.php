<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\TransferKind;
use App\Models\Transfer;
use Database\Factories\Support\AnyOperator;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transfer>
 */
class TransferFactory extends Factory
{
    /** @var class-string<Transfer> */
    protected $model = Transfer::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $type = Czech::pick(TransferKind::cases());
        $when = Czech::faker()->dateTimeBetween('-1 year');

        return [
            'operator_id' => static fn (array $given): ?int => isset($given['origin_id']) || isset($given['destination_id']) ? null : AnyOperator::id(),
            'type' => $type,
            'datetime' => $when,
            'creation_datetime' => $when,
            'text' => match ($type) {
                TransferKind::MemberFee => 'Členský příspěvek',
                TransferKind::EntranceFee => 'Vstupní příspěvek',
                TransferKind::DeviceFee => 'Splátka za zařízení',
                default => 'Přiřazení platby',
            },
            'amount' => Czech::pick([150, 250, 300, 350, 500, 700, 1000]),
        ];
    }
}
