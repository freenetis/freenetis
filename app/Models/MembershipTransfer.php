<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\MembershipTransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipTransfer extends Model
{
    /** @use HasFactory<MembershipTransferFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'membership_transfers';

    /** @var list<string> */
    protected $fillable = [
        'from_member_id',
        'to_member_id',
    ];

    /** @return BelongsTo<Member, $this> */
    public function fromMember(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function toMember(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'from_member_id' => 'integer',
            'to_member_id' => 'integer',
        ];
    }
}
