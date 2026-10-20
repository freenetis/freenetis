<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\KeyBorrowingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KeyBorrowing extends Model
{
    /** @use HasFactory<KeyBorrowingFactory> */
    use HasFactory;

    protected $table = 'key_borrowings';

    /** @var list<string> */
    protected $fillable = [
        'key_id',
        'user_id',
        'note',
        'borrow_datetime',
        'return_datetime',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'key_id' => 'integer',
            'user_id' => 'integer',
            'borrow_datetime' => 'datetime',
            'return_datetime' => 'datetime',
        ];
    }
}
