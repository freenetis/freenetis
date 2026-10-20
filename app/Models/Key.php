<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\KeyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Key extends Model
{
    /** @use HasFactory<KeyFactory> */
    use HasFactory;

    protected $table = 'keys';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'sequence_id',
        'address_point_id',
        'sequence_number',
        'note',
        'user_id',
        'datetime',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sequence_id' => 'integer',
            'address_point_id' => 'integer',
            'user_id' => 'integer',
            'datetime' => 'datetime',
        ];
    }
}
