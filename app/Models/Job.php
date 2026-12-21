<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\ApprovalState;
use Database\Factories\JobFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    /** @use HasFactory<JobFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'jobs';

    /** @var list<string> */
    protected $fillable = [
        'job_report_id',
        'ticket_id',
        'user_id',
        'previous_rejected_work_id',
        'added_by_id',
        'approval_template_id',
        'description',
        'suggest_amount',
        'date',
        'create_date',
        'hours',
        'km',
        'state',
        'transfer_id',
        'comments_thread_id',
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

    /** @return BelongsTo<CommentsThread, $this> */
    public function commentsThread(): BelongsTo
    {
        return $this->belongsTo(CommentsThread::class);
    }

    /** @return BelongsTo<JobReport, $this> */
    public function jobReport(): BelongsTo
    {
        return $this->belongsTo(JobReport::class);
    }

    /** @return BelongsTo<Job, $this> */
    public function previousRejectedWork(): BelongsTo
    {
        return $this->belongsTo(Job::class);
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

    /** @return HasMany<Job, $this> */
    public function replacements(): HasMany
    {
        return $this->hasMany(Job::class, 'previous_rejected_work_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'job_report_id' => 'integer',
            'ticket_id' => 'integer',
            'user_id' => 'integer',
            'previous_rejected_work_id' => 'integer',
            'added_by_id' => 'integer',
            'approval_template_id' => 'integer',
            'suggest_amount' => 'integer',
            'date' => 'date:Y-m-d',
            'create_date' => 'datetime',
            'hours' => 'decimal:3',
            'km' => 'integer',
            'state' => ApprovalState::class,
            'transfer_id' => 'integer',
            'comments_thread_id' => 'integer',
        ];
    }
}
