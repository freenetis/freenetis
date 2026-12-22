<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\TransferKind;
use Database\Factories\TransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transfer extends Model
{
    /** @use HasFactory<TransferFactory> */
    use BelongsToOperator, BelongsToTenant, HasFactory;

    protected $table = 'transfers';

    /** @var list<string> */
    protected $fillable = [
        'operator_id',
        'origin_id',
        'destination_id',
        'previous_transfer_id',
        'member_id',
        'user_id',
        'type',
        'datetime',
        'creation_datetime',
        'text',
        'amount',
    ];

    /** @return list<string> */
    protected function operatorFrom(): array
    {
        return ['origin', 'destination'];
    }

    /** @return BelongsTo<Account, $this> */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<Account, $this> */
    public function origin(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<Transfer, $this> */
    public function previousTransfer(): BelongsTo
    {
        return $this->belongsTo(Transfer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<BankTransfer, $this> */
    public function bankTransfers(): HasMany
    {
        return $this->hasMany(BankTransfer::class);
    }

    /** @return HasMany<Transfer, $this> */
    public function followingTransfers(): HasMany
    {
        return $this->hasMany(Transfer::class, 'previous_transfer_id');
    }

    /** @return HasMany<JobReport, $this> */
    public function jobReports(): HasMany
    {
        return $this->hasMany(JobReport::class);
    }

    /** @return HasMany<Job, $this> */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'operator_id' => 'integer',
            'origin_id' => 'integer',
            'destination_id' => 'integer',
            'previous_transfer_id' => 'integer',
            'member_id' => 'integer',
            'user_id' => 'integer',
            'type' => TransferKind::class,
            'datetime' => 'datetime',
            'creation_datetime' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }
}
