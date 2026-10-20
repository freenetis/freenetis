<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\StreetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Street extends Model
{
    /** @use HasFactory<StreetFactory> */
    use HasFactory;

    protected $table = 'streets';

    /** @var list<string> */
    protected $fillable = [
        'town_id',
        'street',
        'gps',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'town_id' => 'integer',
        ];
    }
}
