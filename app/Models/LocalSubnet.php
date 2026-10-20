<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LocalSubnetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LocalSubnet extends Model
{
    /** @use HasFactory<LocalSubnetFactory> */
    use HasFactory;

    protected $table = 'local_subnets';

    /** @var list<string> */
    protected $fillable = [
        'network_address',
    ];
}
