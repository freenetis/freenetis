<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SequenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Sequence extends Model
{
    /** @use HasFactory<SequenceFactory> */
    use HasFactory;

    protected $table = 'sequences';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'prefix',
        'starting_value',
        'num_length',
        'active',
        'type',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starting_value' => 'integer',
            'num_length' => 'integer',
            'active' => 'boolean',
            'type' => 'integer',
        ];
    }
}
