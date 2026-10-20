<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\IfacesVlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IfacesVlan extends Model
{
    /** @use HasFactory<IfacesVlanFactory> */
    use HasFactory;

    protected $table = 'ifaces_vlans';

    /** @var list<string> */
    protected $fillable = [
        'iface_id',
        'vlan_id',
        'tagged',
        'port_vlan',
    ];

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
