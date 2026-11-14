<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\VariableSymbolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VariableSymbol extends Model
{
    /** @use HasFactory<VariableSymbolFactory> */
    use HasFactory;

    protected $table = 'variable_symbols';

    /** @var list<string> */
    protected $fillable = [
        'account_id',
        'variable_symbol',
    ];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'account_id' => 'integer',
        ];
    }
}
