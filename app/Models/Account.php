<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\TransferKind;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property int|null $affiliation_id */
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use BelongsToOperator, BelongsToTenant, HasFactory;

    protected $table = 'accounts';

    /** @var list<string> */
    protected $fillable = [
        'operator_id',
        'affiliation_id',
        'member_id',
        'name',
        'account_attribute_id',
        'balance',
        'comment',
        'comments_thread_id',
    ];

    /** @return list<string> */
    protected function operatorFrom(): array
    {
        return ['affiliation'];
    }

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

    /** @return BelongsTo<Affiliation, $this> */
    public function affiliation(): BelongsTo
    {
        return $this->belongsTo(Affiliation::class);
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

    /**
     * What was paid into this account as the entrance fee.
     *
     * The old version sums the transfers of that kind leaving the member's
     * own account (`members.php:2247`), so the account is the origin.
     *
     * @return HasMany<Transfer, $this>
     */
    public function entranceFeeTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'origin_id')->where('type', TransferKind::EntranceFee);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'operator_id' => 'integer',
            'affiliation_id' => 'integer',
            'member_id' => 'integer',
            'account_attribute_id' => 'integer',
            'balance' => 'decimal:2',
            'comments_thread_id' => 'integer',
        ];
    }
}
