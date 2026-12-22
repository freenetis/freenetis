<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AccountAttributeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountAttribute extends Model
{
    /** @use HasFactory<AccountAttributeFactory> */
    use HasFactory;

    /**
     * Accounting code of a member's credit account. `account_attributes.id` is
     * the accounting code itself, not a sequence, hence `$incrementing = false`.
     */
    public const int CREDIT = 221100;

    /** The operator's account regular fees go to. */
    public const int OPERATING = 221101;

    /** The operator's account entrance fees go to. */
    public const int INFRASTRUCTURE = 221102;

    protected $table = 'account_attributes';

    public $incrementing = false;

    /** @var list<string> */
    protected $fillable = [
        'id',
        'name',
        'type',
        'kind',
        'activity',
        'track_balance',
        'line',
        'line_short',
        'line_credits',
        'line_credits_short',
        'comment',
    ];

    /**
     * Legacy declares `has_one`, yet every member's account carries the same
     * attribute.
     *
     * @return HasMany<Account, $this>
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'kind' => 'integer',
            'activity' => 'boolean',
            'track_balance' => 'boolean',
            'line' => 'integer',
            'line_short' => 'integer',
            'line_credits' => 'integer',
            'line_credits_short' => 'integer',
        ];
    }
}
