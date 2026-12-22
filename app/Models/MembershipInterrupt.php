<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\MembershipInterruptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipInterrupt extends Model
{
    /** @use HasFactory<MembershipInterruptFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'membership_interrupts';

    /** @var list<string> */
    protected $fillable = [
        'affiliation_id',
        'members_fee_id',
        'comment',
        'end_after_interrupt_end',
    ];

    /** @return BelongsTo<Affiliation, $this> */
    public function affiliation(): BelongsTo
    {
        return $this->belongsTo(Affiliation::class);
    }

    /** @return BelongsTo<MembersFee, $this> */
    public function membersFee(): BelongsTo
    {
        return $this->belongsTo(MembersFee::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'affiliation_id' => 'integer',
            'members_fee_id' => 'integer',
            'end_after_interrupt_end' => 'integer',
        ];
    }
}
