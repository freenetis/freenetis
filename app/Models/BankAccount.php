<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BankAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BankAccount extends Model
{
    /** @use HasFactory<BankAccountFactory> */
    use HasFactory;

    protected $table = 'bank_accounts';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'member_id',
        'account_nr',
        'bank_nr',
        'type',
        'settings',
        'IBAN',
        'SWIFT',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'type' => 'integer',
            'settings' => 'array',
        ];
    }
}
