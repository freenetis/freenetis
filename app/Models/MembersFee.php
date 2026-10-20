<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MembersFeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MembersFee extends Model
{
    /** @use HasFactory<MembersFeeFactory> */
    use HasFactory;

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

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fee_id' => 'integer',
            'member_id' => 'integer',
            'activation_date' => 'date',
            'deactivation_date' => 'date',
            'priority' => 'integer',
        ];
    }
}
