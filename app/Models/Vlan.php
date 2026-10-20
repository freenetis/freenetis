<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\VlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vlan extends Model
{
    /** @use HasFactory<VlanFactory> */
    use HasFactory;

    protected $table = 'vlans';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'tag_802_1q',
        'comment',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tag_802_1q' => 'integer',
        ];
    }
}
