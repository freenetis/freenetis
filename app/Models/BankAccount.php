<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\BankAccountKind;
use Database\Factories\BankAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankAccount extends Model
{
    /** @use HasFactory<BankAccountFactory> */
    use BelongsToOperator, BelongsToTenant, HasFactory;

    protected $table = 'bank_accounts';

    /** @var list<string> */
    protected $fillable = [
        'operator_id',
        'name',
        'member_id',
        'account_nr',
        'bank_nr',
        'type',
        'settings',
        'IBAN',
        'SWIFT',
    ];

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return HasMany<BankAccountsAutomaticalDownload, $this> */
    public function bankAccountsAutomaticalDownloads(): HasMany
    {
        return $this->hasMany(BankAccountsAutomaticalDownload::class);
    }

    /** @return HasMany<BankStatement, $this> */
    public function bankStatements(): HasMany
    {
        return $this->hasMany(BankStatement::class);
    }

    /** @return HasMany<BankTransfer, $this> */
    public function incomingBankTransfers(): HasMany
    {
        return $this->hasMany(BankTransfer::class, 'destination_id');
    }

    /** @return HasMany<BankTransfer, $this> */
    public function outgoingBankTransfers(): HasMany
    {
        return $this->hasMany(BankTransfer::class, 'origin_id');
    }

    /** @return BelongsToMany<Account, $this> */
    public function accounts(): BelongsToMany
    {
        return $this->belongsToMany(Account::class, 'accounts_bank_accounts');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'operator_id' => 'integer',
            'member_id' => 'integer',
            'type' => BankAccountKind::class,
            'settings' => 'array',
        ];
    }
}
