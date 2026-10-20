<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TownFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Town extends Model
{
    /** @use HasFactory<TownFactory> */
    use HasFactory;

    protected $table = 'towns';

    /** @var list<string> */
    protected $fillable = [
        'zip_code',
        'town',
        'quarter',
        'gps',
    ];
}
