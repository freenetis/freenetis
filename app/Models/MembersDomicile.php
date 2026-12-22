<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\MembersDomicileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembersDomicile extends Model
{
    /** @use HasFactory<MembersDomicileFactory> */
    use Audited, BelongsToTenant, HasFactory;

    protected $table = 'members_domiciles';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'address_point_id',
    ];

    /** @return BelongsTo<AddressPoint, $this> */
    public function addressPoint(): BelongsTo
    {
        return $this->belongsTo(AddressPoint::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'address_point_id' => 'integer',
        ];
    }
}
