<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\OperatorDefaultFeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The fee of everyone affiliated with the operator who has none of their own at the time. */
class OperatorDefaultFee extends Model
{
    /** @use HasFactory<OperatorDefaultFeeFactory> */
    use BelongsToOperator, BelongsToTenant, HasFactory;

    protected $table = 'operator_default_fees';

    /** @var list<string> */
    protected $fillable = [
        'operator_id',
        'fee_id',
        'activation_date',
        'deactivation_date',
        'priority',
        'comment',
    ];

    /** @return list<string> */
    protected function operatorFrom(): array
    {
        return ['fee'];
    }

    /** @return BelongsTo<Fee, $this> */
    public function fee(): BelongsTo
    {
        return $this->belongsTo(Fee::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'operator_id' => 'integer',
            'fee_id' => 'integer',
            'activation_date' => 'date:Y-m-d',
            'deactivation_date' => 'date:Y-m-d',
            'priority' => 'integer',
        ];
    }
}
