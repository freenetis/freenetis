<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TicketsChangesDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketsChangesDetail extends Model
{
    /** @use HasFactory<TicketsChangesDetailFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'tickets_changes_details';

    /** @var list<string> */
    protected $fillable = [
        'tickets_change_id',
        'attribute',
        'old_value',
        'new_value',
    ];

    /** @return BelongsTo<TicketsChange, $this> */
    public function ticketsChange(): BelongsTo
    {
        return $this->belongsTo(TicketsChange::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tickets_change_id' => 'integer',
        ];
    }
}
