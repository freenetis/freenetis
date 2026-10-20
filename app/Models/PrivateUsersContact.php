<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PrivateUsersContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PrivateUsersContact extends Model
{
    /** @use HasFactory<PrivateUsersContactFactory> */
    use HasFactory;

    protected $table = 'private_users_contacts';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'contact_id',
        'description',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'contact_id' => 'integer',
        ];
    }
}
