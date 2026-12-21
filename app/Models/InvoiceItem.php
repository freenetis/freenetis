<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\InvoiceItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    /** @use HasFactory<InvoiceItemFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'invoice_items';

    /** @var list<string> */
    protected $fillable = [
        'invoice_id',
        'name',
        'code',
        'quantity',
        'author_fee',
        'contractual_increase',
        'service',
        'price',
        'vat',
    ];

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'invoice_id' => 'integer',
            'quantity' => 'decimal:3',
            'author_fee' => 'decimal:2',
            'contractual_increase' => 'decimal:2',
            'service' => 'boolean',
            'price' => 'decimal:2',
            'vat' => 'decimal:2',
        ];
    }
}
