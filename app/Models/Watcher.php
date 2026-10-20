<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\WatcherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Watcher extends Model
{
    /** @use HasFactory<WatcherFactory> */
    use HasFactory;

    protected $table = 'watchers';

    /** @var list<string> */
    protected $fillable = [
        'aro_id',
        'aro_type',
        'type',
        'fk_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'aro_id' => 'integer',
            'aro_type' => 'integer',
            'type' => 'integer',
            'fk_id' => 'integer',
        ];
    }
}
