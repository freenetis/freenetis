<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ApprovalTemplateItem;
use App\Models\ApprovalType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalTemplateItem>
 */
class ApprovalTemplateItemFactory extends Factory
{
    /** @var class-string<ApprovalTemplateItem> */
    protected $model = ApprovalTemplateItem::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'approval_type_id' => ApprovalType::factory(),
            'priority' => fake()->numberBetween(1, 1000),
        ];
    }
}
