<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MaterialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Material extends Model
{
    /** @use HasFactory<MaterialFactory> */
    use HasFactory;

    protected $table = 'materials';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'default_units',
        'ean',
        'serial_number',
        'part_number',
        'default_unit_price',
        'is_default',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'default_unit_price' => 'decimal:2',
            'is_default' => 'boolean',
        ];
    }
}
