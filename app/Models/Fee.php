<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\FeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Fee extends Model
{
    /** @use HasFactory<FeeFactory> */
    use HasFactory;

    protected $table = 'fees';

    /** @var list<string> */
    protected $fillable = [
        'readonly',
        'fee',
        'from',
        'to',
        'type_id',
        'name',
        'special_type_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'readonly' => 'boolean',
            'fee' => 'decimal:2',
            'from' => 'date',
            'to' => 'date',
            'type_id' => 'integer',
            'special_type_id' => 'integer',
        ];
    }
}
