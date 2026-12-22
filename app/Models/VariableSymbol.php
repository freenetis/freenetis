<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\VariableSymbolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VariableSymbol extends Model
{
    /** @use HasFactory<VariableSymbolFactory> */
    use BelongsToOperator, BelongsToTenant, HasFactory;

    protected $table = 'variable_symbols';

    /** @var list<string> */
    protected $fillable = [
        'operator_id',
        'account_id',
        'variable_symbol',
    ];

    /** @return list<string> */
    protected function operatorFrom(): array
    {
        return ['account'];
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'operator_id' => 'integer',
            'account_id' => 'integer',
        ];
    }
}
