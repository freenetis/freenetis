<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LoginLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LoginLog extends Model
{
    /** @use HasFactory<LoginLogFactory> */
    use HasFactory;

    protected $table = 'login_logs';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'time',
        'IP_address',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'time' => 'datetime',
        ];
    }
}
