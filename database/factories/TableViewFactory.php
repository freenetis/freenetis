<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TableView;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TableView>
 */
class TableViewFactory extends Factory
{
    /** @var class-string<TableView> */
    protected $model = TableView::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'table' => 'members',
            'user_id' => User::factory(),
            'name' => fake()->unique()->words(2, true),
            'definition' => self::registered('1'),
        ];
    }

    /** Published in the tenant written into. */
    public function public(): static
    {
        return $this->state(fn (): array => ['is_public' => true, 'tenant_id' => app(Tenancy::class)->writing()]);
    }

    /** @return array<string, mixed> members by whether they registered */
    public static function registered(string $registered): array
    {
        return [
            'v' => 1,
            'sort' => 'name',
            'search' => null,
            'filters' => [['name' => 'registration', 'conditions' => [['operation' => 'is', 'value' => $registered]]]],
            'columns' => null,
            'per_page' => null,
        ];
    }
}
