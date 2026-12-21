<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\SubnetsOwnerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubnetsOwner extends Model
{
    /** @use HasFactory<SubnetsOwnerFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'subnets_owners';

    /** @var list<string> */
    protected $fillable = [
        'subnet_id',
        'member_id',
        'redirect',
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
            'subnet_id' => 'integer',
            'member_id' => 'integer',
            'redirect' => 'boolean',
        ];
    }
}
