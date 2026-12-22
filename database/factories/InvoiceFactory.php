<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\InvoiceDirection;
use App\Models\Invoice;
use Database\Factories\Support\AnyOperator;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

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
        $issued = Czech::faker()->dateTimeBetween('-1 year');
        $town = Czech::town();

        return [
            'operator_id' => static fn (array $given): ?int => isset($given['sequence_id']) ? null : AnyOperator::id(),
            'partner_company' => Czech::company(),
            'partner_street' => Czech::street(),
            'partner_street_number' => Czech::houseNumber(),
            'partner_town' => $town[1],
            'partner_zip_code' => $town[0],
            'partner_country' => 'Czech Republic',
            'organization_identifier' => Czech::faker()->numerify('########'),
            'invoice_nr' => (int) $issued->format('Y') * 10000 + Czech::faker()->numberBetween(1, 999),
            'invoice_type' => Czech::pick(InvoiceDirection::cases()),
            'var_sym' => Czech::faker()->numerify('##########'),
            'con_sym' => '0308',
            'date_inv' => $issued->format('Y-m-d'),
            'date_due' => (clone $issued)->modify('+14 days')->format('Y-m-d'),
            'date_vat' => $issued->format('Y-m-d'),
            'vat' => Czech::faker()->boolean(),
            'currency' => 'CZK',
        ];
    }
}
