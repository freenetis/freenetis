<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\MembersFeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembersFee extends Model
{
    /** @use HasFactory<MembersFeeFactory> */
    use BelongsToOperator, BelongsToTenant, HasFactory;

    protected $table = 'members_fees';

    /** @var list<string> */
    protected $fillable = [
        'operator_id',
        'affiliation_id',
        'fee_id',
        'activation_date',
        'deactivation_date',
        'priority',
        'comment',
    ];

    /** @return list<string> */
    protected function operatorFrom(): array
    {
        return ['affiliation', 'fee'];
    }

    /** @return BelongsTo<Fee, $this> */
    public function fee(): BelongsTo
    {
        return $this->belongsTo(Fee::class);
    }

    /** @return BelongsTo<Affiliation, $this> */
    public function affiliation(): BelongsTo
    {
        return $this->belongsTo(Affiliation::class);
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
            'operator_id' => 'integer',
            'affiliation_id' => 'integer',
            'fee_id' => 'integer',
            'activation_date' => 'date:Y-m-d',
            'deactivation_date' => 'date:Y-m-d',
            'priority' => 'integer',
        ];
    }
}
