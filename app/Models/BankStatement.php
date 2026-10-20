<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BankStatementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BankStatement extends Model
{
    /** @use HasFactory<BankStatementFactory> */
    use HasFactory;

    protected $table = 'bank_statements';

    /** @var list<string> */
    protected $fillable = [
        'bank_account_id',
        'user_id',
        'statement_number',
        'type',
        'from',
        'to',
        'opening_balance',
        'closing_balance',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'bank_account_id' => 'integer',
            'user_id' => 'integer',
            'statement_number' => 'integer',
            'from' => 'datetime',
            'to' => 'datetime',
            'opening_balance' => 'decimal:2',
            'closing_balance' => 'decimal:2',
        ];
    }
}
