<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\IfacesRelationshipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IfacesRelationship extends Model
{
    /** @use HasFactory<IfacesRelationshipFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'ifaces_relationships';

    /** @var list<string> */
    protected $fillable = [
        'parent_iface_id',
        'iface_id',
    ];

    /** @return BelongsTo<Iface, $this> */
    public function iface(): BelongsTo
    {
        return $this->belongsTo(Iface::class);
    }

    /** @return BelongsTo<Iface, $this> */
    public function parentIface(): BelongsTo
    {
        return $this->belongsTo(Iface::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'parent_iface_id' => 'integer',
            'iface_id' => 'integer',
        ];
    }
}
