<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SubnetsOwnerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SubnetsOwner extends Model
{
    /** @use HasFactory<SubnetsOwnerFactory> */
    use HasFactory;

    protected $table = 'subnets_owners';

    /** @var list<string> */
    protected $fillable = [
        'subnet_id',
        'member_id',
        'redirect',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'subnet_id' => 'integer',
            'member_id' => 'integer',
            'redirect' => 'boolean',
        ];
    }
}
