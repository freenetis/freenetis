<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archives;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Contracts\Archivable;
use Database\Factories\VlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vlan extends Model implements Archivable
{
    /** @use HasFactory<VlanFactory> */
    use Archives, BelongsToTenant, HasFactory;

    protected $table = 'vlans';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'tag_802_1q',
        'comment',
    ];

    /** @return HasMany<IfacesVlan, $this> */
    public function ifacesVlans(): HasMany
    {
        return $this->hasMany(IfacesVlan::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tag_802_1q' => 'integer',
        ];
    }
}
