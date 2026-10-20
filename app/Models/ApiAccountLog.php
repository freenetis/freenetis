<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ApiAccountLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApiAccountLog extends Model
{
    /** @use HasFactory<ApiAccountLogFactory> */
    use HasFactory;

    protected $table = 'api_account_logs';

    /** @var list<string> */
    protected $fillable = [
        'api_account_id',
        'type',
        'date',
        'description',
        'responsible_user_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'api_account_id' => 'integer',
            'type' => 'integer',
            'date' => 'datetime',
            'responsible_user_id' => 'integer',
        ];
    }
}
