<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonInterface;
use Database\Factories\OperatorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A subject that keeps accounts: whom others are members or customers of. Its name and address are the subject's.
 *
 * @property int $id
 * @property int $member_id
 * @property CarbonInterface|null $founded_on
 */
class Operator extends Model
{
    /** @use HasFactory<OperatorFactory> */
    use Audited, BelongsToTenant, HasFactory;

    protected $table = 'operators';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'founded_on',
    ];

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return HasMany<Affiliation, $this> */
    public function affiliations(): HasMany
    {
        return $this->hasMany(Affiliation::class);
    }

    /** @return HasMany<Account, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /** @return HasMany<BankAccount, $this> */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    /** @return HasMany<Fee, $this> */
    public function fees(): HasMany
    {
        return $this->hasMany(Fee::class);
    }

    /** @return HasMany<MembersFee, $this> */
    public function membersFees(): HasMany
    {
        return $this->hasMany(MembersFee::class);
    }

    /** @return HasMany<OperatorDefaultFee, $this> */
    public function operatorDefaultFees(): HasMany
    {
        return $this->hasMany(OperatorDefaultFee::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return HasMany<MembershipTransfer, $this> */
    public function membershipTransfers(): HasMany
    {
        return $this->hasMany(MembershipTransfer::class);
    }

    /** @return HasMany<Sequence, $this> */
    public function sequences(): HasMany
    {
        return $this->hasMany(Sequence::class);
    }

    /** @return HasMany<Transfer, $this> */
    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class);
    }

    /** @return HasMany<VariableSymbol, $this> */
    public function variableSymbols(): HasMany
    {
        return $this->hasMany(VariableSymbol::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'founded_on' => 'date:Y-m-d',
        ];
    }
}
