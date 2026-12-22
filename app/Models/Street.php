<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\StreetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Street extends Model
{
    /** @use HasFactory<StreetFactory> */
    use Audited, HasFactory;

    protected $table = 'streets';

    /** @var list<string> */
    protected $fillable = [
        'town_id',
        'street',
        'gps',
    ];

    /** @return BelongsTo<Town, $this> */
    public function town(): BelongsTo
    {
        return $this->belongsTo(Town::class);
    }

    /** @return HasMany<AddressPoint, $this> */
    public function addressPoints(): HasMany
    {
        return $this->hasMany(AddressPoint::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'town_id' => 'integer',
        ];
    }
}
