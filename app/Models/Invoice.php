<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\InvoiceDirection;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use BelongsToOperator, BelongsToTenant, HasFactory;

    protected $table = 'invoices';

    /** @var list<string> */
    protected $fillable = [
        'operator_id',
        'member_id',
        'sequence_id',
        'partner_company',
        'partner_name',
        'partner_street',
        'partner_street_number',
        'partner_town',
        'partner_zip_code',
        'partner_country',
        'organization_identifier',
        'vat_organization_identifier',
        'phone_number',
        'email',
        'invoice_nr',
        'invoice_type',
        'account_nr',
        'var_sym',
        'con_sym',
        'date_inv',
        'date_due',
        'date_vat',
        'vat',
        'order_nr',
        'currency',
        'note',
    ];

    /** @return list<string> */
    protected function operatorFrom(): array
    {
        return ['sequence'];
    }

    /**
     * Legacy calls the relation `partner`; with an empty `member_id` it takes
     * the customer from the `partner_*` columns.
     *
     * @return BelongsTo<Member, $this>
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    /** @return BelongsTo<Sequence, $this> */
    public function sequence(): BelongsTo
    {
        return $this->belongsTo(Sequence::class);
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'operator_id' => 'integer',
            'member_id' => 'integer',
            'sequence_id' => 'integer',
            'invoice_nr' => 'integer',
            'invoice_type' => InvoiceDirection::class,
            'date_inv' => 'date:Y-m-d',
            'date_due' => 'date:Y-m-d',
            'date_vat' => 'date:Y-m-d',
            'vat' => 'boolean',
            'order_nr' => 'integer',
        ];
    }
}
