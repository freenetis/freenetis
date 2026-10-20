<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AddressPointFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class AddressPoint extends Model
{
    /** @use HasFactory<AddressPointFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'address_points';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'country_id',
        'town_id',
        'street_id',
        'street_number',
        'gps',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'country_id' => 'integer',
            'town_id' => 'integer',
            'street_id' => 'integer',
        ];
    }
}
