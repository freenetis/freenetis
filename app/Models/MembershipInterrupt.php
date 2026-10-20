<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MembershipInterruptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MembershipInterrupt extends Model
{
    /** @use HasFactory<MembershipInterruptFactory> */
    use HasFactory;

    protected $table = 'membership_interrupts';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'members_fee_id',
        'comment',
        'end_after_interrupt_end',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'members_fee_id' => 'integer',
            'end_after_interrupt_end' => 'integer',
        ];
    }
}
