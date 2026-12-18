<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TableView;
use App\Models\TableViewDefault;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TableViewDefault>
 */
class TableViewDefaultFactory extends Factory
{
    /** @var class-string<TableViewDefault> */
    protected $model = TableViewDefault::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'table' => 'members',
            'table_view_id' => TableView::factory()->public(),
        ];
    }
}
