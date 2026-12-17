<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    /** @var class-string<InvoiceItem> */
    protected $model = InvoiceItem::class;

    /** @var list<array{string, string, float, bool}> name, code, unit price, service */
    private const array ITEMS = [
        ['Připojení k internetu - tarif WIFI M', 'SL-0101', 350.0, true],
        ['Připojení k internetu - tarif OPTIKA S', 'SL-0201', 450.0, true],
        ['Servisní výjezd technika', 'SL-0301', 400.0, true],
        ['Router MikroTik hAP ac²', 'ZB-1001', 1490.0, false],
        ['Anténa Ubiquiti LiteBeam 5AC', 'ZB-1002', 1590.0, false],
        ['Kabel UTP Cat5e venkovní, 1 m', 'ZB-2001', 9.5, false],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$name, $code, $price, $service] = Czech::pick(self::ITEMS);

        return [
            'invoice_id' => Invoice::factory(),
            'name' => $name,
            'code' => $code,
            'quantity' => Czech::faker()->numberBetween(1, 10),
            'author_fee' => 0,
            'contractual_increase' => 0,
            'service' => $service,
            'price' => $price,
            // A rate, not a percentage: the legacy form divides what was typed by 100.
            'vat' => 0.21,
        ];
    }
}
