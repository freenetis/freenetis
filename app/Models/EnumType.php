<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EnumTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EnumType extends Model
{
    /** @use HasFactory<EnumTypeFactory> */
    use HasFactory;

    protected $table = 'enum_types';

    /** @var list<string> */
    protected $fillable = [
        'type_id',
        'value',
        'read_only',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type_id' => 'integer',
            'read_only' => 'boolean',
        ];
    }
}
