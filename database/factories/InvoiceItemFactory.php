<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    /** @var class-string<InvoiceItem> */
    protected $model = InvoiceItem::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'name' => Str::limit(fake()->sentence(), 255, ''),
            'code' => Str::limit(fake()->sentence(), 100, ''),
            'quantity' => fake()->randomFloat(3, 0, 10000),
            'author_fee' => fake()->randomFloat(2, 0, 10000),
            'contractual_increase' => fake()->randomFloat(2, 0, 10000),
            'service' => fake()->boolean(),
            'price' => fake()->randomFloat(2, 0, 10000),
            'vat' => fake()->randomFloat(2, 0, 10000),
        ];
    }
}
