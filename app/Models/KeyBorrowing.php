<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\KeyBorrowingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KeyBorrowing extends Model
{
    /** @use HasFactory<KeyBorrowingFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'key_borrowings';

    /** @var list<string> */
    protected $fillable = [
        'key_id',
        'user_id',
        'note',
        'borrow_datetime',
        'return_datetime',
    ];

    /** @return BelongsTo<Key, $this> */
    public function key(): BelongsTo
    {
        return $this->belongsTo(Key::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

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
