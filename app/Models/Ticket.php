<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\TicketState;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $table = 'tickets';

    /** @var list<string> */
    protected $fillable = [
        'remote_identifier',
        'user_id',
        'member_id',
        'address_point_id',
        'email_queue_id',
        'type',
        'title',
        'name',
        'email',
        'phone',
        'comment',
        'duration',
        'state',
        'priority',
        'planned_date_start',
        'planned_date_end',
        'agreed_date',
        'done_date',
        'auto_close_date',
        'create_date',
    ];

    /** @return BelongsTo<AddressPoint, $this> */
    public function addressPoint(): BelongsTo
    {
        return $this->belongsTo(AddressPoint::class);
    }

    /** @return BelongsTo<EmailQueue, $this> */
    public function emailQueue(): BelongsTo
    {
        return $this->belongsTo(EmailQueue::class);
    }

    /**
     * The kind of ticket — a row an administrator may add to.
     *
     * @return BelongsTo<EnumType, $this>
     */
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(EnumType::class, 'type');
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    /** @return HasMany<TicketsChange, $this> */
    public function ticketsChanges(): HasMany
    {
        return $this->hasMany(TicketsChange::class);
    }

    /** @return HasMany<TicketsComment, $this> */
    public function ticketsComments(): HasMany
    {
        return $this->hasMany(TicketsComment::class);
    }

    /** @return HasMany<TicketsReminder, $this> */
    public function ticketsReminders(): HasMany
    {
        return $this->hasMany(TicketsReminder::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tickets_users');
    }

    /** @return BelongsToMany<File, $this> */
    public function files(): BelongsToMany
    {
        return $this->belongsToMany(File::class, 'tickets_files');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'member_id' => 'integer',
            'address_point_id' => 'integer',
            'email_queue_id' => 'integer',
            'type' => 'integer',
            'state' => TicketState::class,
            'priority' => 'integer',
            'planned_date_start' => 'date:Y-m-d',
            'planned_date_end' => 'date:Y-m-d',
            'agreed_date' => 'datetime',
            'done_date' => 'datetime',
            'auto_close_date' => 'date:Y-m-d',
            'create_date' => 'datetime',
        ];
    }
}
