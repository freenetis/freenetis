<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UsersKeyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UsersKey extends Model
{
    /** @use HasFactory<UsersKeyFactory> */
    use HasFactory;

    protected $table = 'users_keys';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'key',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
        ];
    }
}
