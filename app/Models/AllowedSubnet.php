<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AllowedSubnetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AllowedSubnet extends Model
{
    /** @use HasFactory<AllowedSubnetFactory> */
    use HasFactory;

    protected $table = 'allowed_subnets';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'subnet_id',
        'enabled',
        'last_update',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'subnet_id' => 'integer',
            'enabled' => 'boolean',
            'last_update' => 'datetime',
        ];
    }
}
