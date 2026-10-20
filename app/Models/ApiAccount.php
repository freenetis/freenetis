<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ApiAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApiAccount extends Model
{
    /** @use HasFactory<ApiAccountFactory> */
    use HasFactory;

    protected $table = 'api_accounts';

    /** @var list<string> */
    protected $fillable = [
        'username',
        'token',
        'notification_token',
        'enabled',
        'readonly',
        'allowed_paths',
        'user_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'readonly' => 'boolean',
            'user_id' => 'integer',
        ];
    }
}
