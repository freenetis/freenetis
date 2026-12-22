<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\MembershipTransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipTransfer extends Model
{
    /** @use HasFactory<MembershipTransferFactory> */
    use BelongsToOperator, BelongsToTenant, HasFactory;

    protected $table = 'membership_transfers';

    /** @var list<string> */
    protected $fillable = [
        'operator_id',
        'from_affiliation_id',
        'to_affiliation_id',
    ];

    /** @return list<string> */
    protected function operatorFrom(): array
    {
        return ['fromAffiliation', 'toAffiliation'];
    }

    /** @return BelongsTo<Affiliation, $this> */
    public function fromAffiliation(): BelongsTo
    {
        return $this->belongsTo(Affiliation::class);
    }

    /** @return BelongsTo<Affiliation, $this> */
    public function toAffiliation(): BelongsTo
    {
        return $this->belongsTo(Affiliation::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'operator_id' => 'integer',
            'from_affiliation_id' => 'integer',
            'to_affiliation_id' => 'integer',
        ];
    }
}
