<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ApprovalTemplate;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalTemplate>
 */
class ApprovalTemplateFactory extends Factory
{
    /** @var class-string<ApprovalTemplate> */
    protected $model = ApprovalTemplate::class;

    /** @var list<string> */
    private const array NAMES = ['Běžná práce', 'Požadavek na podporu', 'Nákup materiálu', 'Práce na páteřní síti'];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Czech::pick(self::NAMES),
            'comment' => 'Výchozí šablona pro schvalování prací a požadavků.',
            // What the legacy app computes from the works under the template: 0 unused, 1 and 2 in use.
            'state' => 0,
        ];
    }
}
