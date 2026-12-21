<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\BankStatementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankStatement extends Model
{
    /** @use HasFactory<BankStatementFactory> */
    use BelongsToTenant, HasFactory;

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

    /** @return BelongsTo<BankAccount, $this> */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<BankTransfer, $this> */
    public function bankTransfers(): HasMany
    {
        return $this->hasMany(BankTransfer::class);
    }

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
