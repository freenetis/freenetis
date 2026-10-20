<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MembershipTransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MembershipTransfer extends Model
{
    /** @use HasFactory<MembershipTransferFactory> */
    use HasFactory;

    protected $table = 'membership_transfers';

    /** @var list<string> */
    protected $fillable = [
        'from_member_id',
        'to_member_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'from_member_id' => 'integer',
            'to_member_id' => 'integer',
        ];
    }
}
