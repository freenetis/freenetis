<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SpeedClassFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SpeedClass extends Model
{
    /** @use HasFactory<SpeedClassFactory> */
    use HasFactory;

    protected $table = 'speed_classes';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'd_ceil',
        'd_rate',
        'u_ceil',
        'u_rate',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'd_ceil' => 'integer',
            'd_rate' => 'integer',
            'u_ceil' => 'integer',
            'u_rate' => 'integer',
        ];
    }
}
