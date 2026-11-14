<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    protected $table = 'accounts';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'name',
        'account_attribute_id',
        'balance',
        'comment',
        'comments_thread_id',
    ];

    /** @return BelongsTo<AccountAttribute, $this> */
    public function accountAttribute(): BelongsTo
    {
        return $this->belongsTo(AccountAttribute::class);
    }

    /** @return BelongsTo<CommentsThread, $this> */
    public function commentsThread(): BelongsTo
    {
        return $this->belongsTo(CommentsThread::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return HasMany<Transfer, $this> */
    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'destination_id');
    }

    /** @return HasMany<Transfer, $this> */
    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'origin_id');
    }

    /** @return HasMany<VariableSymbol, $this> */
    public function variableSymbols(): HasMany
    {
        return $this->hasMany(VariableSymbol::class);
    }

    /** @return BelongsToMany<BankAccount, $this> */
    public function bankAccounts(): BelongsToMany
    {
        return $this->belongsToMany(BankAccount::class, 'accounts_bank_accounts');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'account_attribute_id' => 'integer',
            'balance' => 'decimal:2',
            'comments_thread_id' => 'integer',
        ];
    }
}
