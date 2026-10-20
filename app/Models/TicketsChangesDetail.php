<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TicketsChangesDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TicketsChangesDetail extends Model
{
    /** @use HasFactory<TicketsChangesDetailFactory> */
    use HasFactory;

    protected $table = 'tickets_changes_details';

    /** @var list<string> */
    protected $fillable = [
        'tickets_change_id',
        'attribute',
        'old_value',
        'new_value',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tickets_change_id' => 'integer',
        ];
    }
}
