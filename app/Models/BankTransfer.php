<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\BankTransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankTransfer extends Model
{
    /** @use HasFactory<BankTransferFactory> */
    use BelongsToTenant, HasFactory;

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

    /** @return BelongsTo<BankStatement, $this> */
    public function bankStatement(): BelongsTo
    {
        return $this->belongsTo(BankStatement::class);
    }

    /** @return BelongsTo<BankAccount, $this> */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /** @return BelongsTo<BankAccount, $this> */
    public function origin(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /** @return BelongsTo<Transfer, $this> */
    public function transfer(): BelongsTo
    {
        return $this->belongsTo(Transfer::class);
    }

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
