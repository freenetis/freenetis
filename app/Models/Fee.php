<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\FeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fee extends Model
{
    /** @use HasFactory<FeeFactory> */
    use BelongsToOperator, BelongsToTenant, HasFactory;

    protected $table = 'fees';

    /** @var list<string> */
    protected $fillable = [
        'operator_id',
        'readonly',
        'fee',
        'from',
        'to',
        'type_id',
        'name',
        'special_type_id',
    ];

    /** @return BelongsTo<EnumType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(EnumType::class);
    }

    /** @return HasMany<OperatorDefaultFee, $this> */
    public function operatorDefaultFees(): HasMany
    {
        return $this->hasMany(OperatorDefaultFee::class);
    }

    /** @return HasMany<MembersFee, $this> */
    public function membersFees(): HasMany
    {
        return $this->hasMany(MembersFee::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'operator_id' => 'integer',
            'readonly' => 'boolean',
            'fee' => 'decimal:2',
            'from' => 'date:Y-m-d',
            'to' => 'date:Y-m-d',
            'type_id' => 'integer',
            'special_type_id' => 'integer',
        ];
    }
}
