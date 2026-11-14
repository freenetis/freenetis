<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\InvoiceDirection;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /** @var class-string<Invoice> */
    protected $model = Invoice::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'invoice_nr' => fake()->numberBetween(1, 1000),
            'invoice_type' => fake()->randomElement(InvoiceDirection::cases()),
            'var_sym' => fake()->paragraph(),
            'date_inv' => fake()->date(),
            'date_due' => fake()->date(),
            'date_vat' => fake()->date(),
            'vat' => fake()->boolean(),
            'currency' => Str::upper(Str::random(3)),
        ];
    }
}
