<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\AllowedSubnetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllowedSubnet extends Model
{
    /** @use HasFactory<AllowedSubnetFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'allowed_subnets';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'subnet_id',
        'enabled',
        'last_update',
    ];

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<Subnet, $this> */
    public function subnet(): BelongsTo
    {
        return $this->belongsTo(Subnet::class);
    }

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
