<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\IfacesRelationshipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IfacesRelationship extends Model
{
    /** @use HasFactory<IfacesRelationshipFactory> */
    use HasFactory;

    protected $table = 'ifaces_relationships';

    /** @var list<string> */
    protected $fillable = [
        'parent_iface_id',
        'iface_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'parent_iface_id' => 'integer',
            'iface_id' => 'integer',
        ];
    }
}
