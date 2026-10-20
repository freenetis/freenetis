<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\JobReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class JobReport extends Model
{
    /** @use HasFactory<JobReportFactory> */
    use HasFactory;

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

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'ticket_id' => 'integer',
            'added_by_id' => 'integer',
            'transfer_id' => 'integer',
            'approval_template_id' => 'integer',
            'state' => 'integer',
            'price_per_hour' => 'decimal:2',
            'price_per_km' => 'decimal:2',
            'concept' => 'boolean',
            'payment_type' => 'boolean',
        ];
    }
}
