<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\TownFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Town extends Model
{
    /** @use HasFactory<TownFactory> */
    use Audited, HasFactory;

    protected $table = 'towns';

    /** @var list<string> */
    protected $fillable = [
        'zip_code',
        'town',
        'quarter',
        'gps',
    ];

    /** @return HasMany<AddressPoint, $this> */
    public function addressPoints(): HasMany
    {
        return $this->hasMany(AddressPoint::class);
    }

    /** @return HasMany<Street, $this> */
    public function streets(): HasMany
    {
        return $this->hasMany(Street::class);
    }
}
