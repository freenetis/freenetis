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
     * Stará verze deklaruje `has_one` (`models/account_attribute.php:33`),
     * ale týž atribut nese účet každého člena.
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
