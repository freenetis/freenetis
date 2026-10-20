<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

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
