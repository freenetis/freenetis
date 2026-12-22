<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\SequenceKind;
use App\Models\Sequence;
use Database\Factories\Support\AnyOperator;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sequence>
 */
class SequenceFactory extends Factory
{
    /** @var class-string<Sequence> */
    protected $model = Sequence::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Czech::town()[1],
            'prefix' => Czech::pick(['A', 'B', 'C', 'K', 'F']),
            'type' => Czech::pick(SequenceKind::cases()),
            'operator_id' => static fn (array $given): ?int => $given['type'] === SequenceKind::Key ? null : AnyOperator::id(),
        ];
    }
}
