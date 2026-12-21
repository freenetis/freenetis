<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\IfacesVlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IfacesVlan extends Model
{
    /** @use HasFactory<IfacesVlanFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'ifaces_vlans';

    /** @var list<string> */
    protected $fillable = [
        'iface_id',
        'vlan_id',
        'tagged',
        'port_vlan',
    ];

    /** @return BelongsTo<Iface, $this> */
    public function iface(): BelongsTo
    {
        return $this->belongsTo(Iface::class);
    }

    /** @return BelongsTo<Vlan, $this> */
    public function vlan(): BelongsTo
    {
        return $this->belongsTo(Vlan::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'iface_id' => 'integer',
            'vlan_id' => 'integer',
            'tagged' => 'boolean',
            'port_vlan' => 'boolean',
        ];
    }
}
