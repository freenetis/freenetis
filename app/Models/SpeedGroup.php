<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SpeedGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SpeedGroup extends Model
{
    /** @use HasFactory<SpeedGroupFactory> */
    use HasFactory;

    protected $table = 'speed_groups';

    /** @var list<string> */
    protected $fillable = [
        'speed_group_id',
        'name',
        'd_ceil',
        'u_ceil',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'speed_group_id' => 'integer',
            'd_ceil' => 'integer',
            'u_ceil' => 'integer',
        ];
    }
}
