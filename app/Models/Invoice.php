<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected $table = 'invoices';

    /** @var list<string> */
    protected $fillable = [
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

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'sequence_id' => 'integer',
            'invoice_nr' => 'integer',
            'invoice_type' => 'boolean',
            'date_inv' => 'date',
            'date_due' => 'date',
            'date_vat' => 'date',
            'vat' => 'boolean',
            'order_nr' => 'integer',
        ];
    }
}
