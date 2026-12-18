<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TableColumnChoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TableColumnChoice>
 */
class TableColumnChoiceFactory extends Factory
{
    /** @var class-string<TableColumnChoice> */
    protected $model = TableColumnChoice::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'table' => 'members',
            'choice' => ['v' => 1, 'shown' => ['entrance_date'], 'hidden' => []],
        ];
    }
}
