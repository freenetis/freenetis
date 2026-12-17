<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ApprovalType;
use App\Models\Enums\ApprovalRule;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalType>
 */
class ApprovalTypeFactory extends Factory
{
    /** @var class-string<ApprovalType> */
    protected $model = ApprovalType::class;

    /** @var list<array{string, string}> */
    private const array TYPES = [
        ['Správní rada', 'Hlasování správní rady, rozhoduje nadpoloviční většina.'],
        ['Podpora', 'Poskytování podpory, stačí hlas jednoho oprávněného.'],
        ['Kontrolní komise', 'Hlasování kontrolní komise o větších částkách.'],
        ['Technici', 'Vyjádření techniků k odvedené práci.'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$name, $comment] = Czech::pick(self::TYPES);

        return [
            'name' => $name,
            'comment' => $comment,
            'type' => Czech::pick(ApprovalRule::cases()),
            'majority_percent' => Czech::pick([51, 51, 60, 67, 100]),
            'aro_group_id' => Czech::faker()->numberBetween(1, 40),
            'min_suggest_amount' => Czech::pick([0, 0, 500, 2000]),
        ];
    }
}
