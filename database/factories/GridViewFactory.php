<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GridView;
use App\Ui\Grid\Views\ViewKind;
use App\Ui\Grid\Views\ViewVisibility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GridView>
 */
class GridViewFactory extends Factory
{
    /** @var class-string<GridView> */
    protected $model = GridView::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'grid_id' => 'members-show-all-grid',
            'name' => fake()->words(2, true),
            'definition' => [
                'v' => 1,
                'filter' => ['match' => 'all', 'conditions' => []],
                'columns' => null,
                'sort' => [],
                'search' => '',
                'per_page' => 50,
            ],
        ];
    }

    public function shared(): static
    {
        return $this->state(fn (): array => [
            'user_id' => null,
            'visibility' => ViewVisibility::Shared,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['kind' => ViewKind::Draft, 'name' => '']);
    }
}
