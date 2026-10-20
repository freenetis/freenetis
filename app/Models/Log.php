<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Log extends Model
{
    /** @use HasFactory<LogFactory> */
    use HasFactory;

    protected $table = 'logs';

    /** @var list<string> */
    protected $fillable = [
        'table_name',
        'values',
        'time',
        'action',
        'object_id',
        'user_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'values' => 'array',
            'time' => 'datetime',
            'action' => 'integer',
            'object_id' => 'integer',
            'user_id' => 'integer',
        ];
    }
}
