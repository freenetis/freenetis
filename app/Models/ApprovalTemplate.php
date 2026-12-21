<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\ApprovalTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalTemplate extends Model
{
    /** @use HasFactory<ApprovalTemplateFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'approval_templates';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'comment',
        'state',
    ];

    /** @return HasMany<ApprovalTemplateItem, $this> */
    public function approvalTemplateItems(): HasMany
    {
        return $this->hasMany(ApprovalTemplateItem::class);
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

    /** @return HasMany<Request, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(Request::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'state' => 'integer',
        ];
    }
}
