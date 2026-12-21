<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\MembersFeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembersFee extends Model
{
    /** @use HasFactory<MembersFeeFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'members_fees';

    /** @var list<string> */
    protected $fillable = [
        'fee_id',
        'member_id',
        'activation_date',
        'deactivation_date',
        'priority',
        'comment',
    ];

    /** @return BelongsTo<Fee, $this> */
    public function fee(): BelongsTo
    {
        return $this->belongsTo(Fee::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return HasMany<MembershipInterrupt, $this> */
    public function membershipInterrupts(): HasMany
    {
        return $this->hasMany(MembershipInterrupt::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fee_id' => 'integer',
            'member_id' => 'integer',
            'activation_date' => 'date:Y-m-d',
            'deactivation_date' => 'date:Y-m-d',
            'priority' => 'integer',
        ];
    }
}
