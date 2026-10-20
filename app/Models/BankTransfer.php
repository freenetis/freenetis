<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BankTransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BankTransfer extends Model
{
    /** @use HasFactory<BankTransferFactory> */
    use HasFactory;

    protected $table = 'bank_transfers';

    /** @var list<string> */
    protected $fillable = [
        'origin_id',
        'destination_id',
        'transfer_id',
        'bank_statement_id',
        'transaction_code',
        'number',
        'variable_symbol',
        'constant_symbol',
        'specific_symbol',
        'comment',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'origin_id' => 'integer',
            'destination_id' => 'integer',
            'transfer_id' => 'integer',
            'bank_statement_id' => 'integer',
            'transaction_code' => 'integer',
            'number' => 'integer',
            'variable_symbol' => 'integer',
            'constant_symbol' => 'integer',
            'specific_symbol' => 'integer',
        ];
    }
}
