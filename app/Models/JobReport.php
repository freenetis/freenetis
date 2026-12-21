<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\JobReportPayment;
use App\Models\Enums\JobReportState;
use Database\Factories\JobReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobReport extends Model
{
    /** @use HasFactory<JobReportFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'job_reports';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'ticket_id',
        'added_by_id',
        'transfer_id',
        'approval_template_id',
        'description',
        'type',
        'state',
        'price_per_hour',
        'price_per_km',
        'concept',
        'payment_type',
    ];

    /** @return BelongsTo<User, $this> */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<ApprovalTemplate, $this> */
    public function approvalTemplate(): BelongsTo
    {
        return $this->belongsTo(ApprovalTemplate::class);
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<Transfer, $this> */
    public function transfer(): BelongsTo
    {
        return $this->belongsTo(Transfer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<JobReportMaterial, $this> */
    public function jobReportMaterials(): HasMany
    {
        return $this->hasMany(JobReportMaterial::class);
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
            'user_id' => 'integer',
            'ticket_id' => 'integer',
            'added_by_id' => 'integer',
            'transfer_id' => 'integer',
            'approval_template_id' => 'integer',
            'state' => JobReportState::class,
            'price_per_hour' => 'decimal:2',
            'price_per_km' => 'decimal:2',
            'concept' => 'boolean',
            'payment_type' => JobReportPayment::class,
        ];
    }
}
