<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\WatchedKind;
use App\Models\Enums\WatcherSubject;
use Database\Factories\WatcherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Watcher extends Model
{
    /** @use HasFactory<WatcherFactory> */
    use BelongsToTenant, HasFactory;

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
            'aro_type' => WatcherSubject::class,
            'type' => WatchedKind::class,
            'fk_id' => 'integer',
        ];
    }
}
