<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CloudFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Cloud extends Model
{
    /** @use HasFactory<CloudFactory> */
    use HasFactory;

    protected $table = 'clouds';

    /** @var list<string> */
    protected $fillable = [
        'name',
    ];
}
