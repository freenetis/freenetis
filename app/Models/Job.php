<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\JobFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Job extends Model
{
    /** @use HasFactory<JobFactory> */
    use HasFactory;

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
            'date' => 'date',
            'create_date' => 'datetime',
            'hours' => 'decimal:3',
            'km' => 'integer',
            'state' => 'integer',
            'transfer_id' => 'integer',
            'comments_thread_id' => 'integer',
        ];
    }
}
