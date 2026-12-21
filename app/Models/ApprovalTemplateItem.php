<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\ApprovalTemplateItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalTemplateItem extends Model
{
    /** @use HasFactory<ApprovalTemplateItemFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'approval_template_items';

    /** @var list<string> */
    protected $fillable = [
        'approval_template_id',
        'approval_type_id',
        'priority',
    ];

    /** @return BelongsTo<ApprovalTemplate, $this> */
    public function approvalTemplate(): BelongsTo
    {
        return $this->belongsTo(ApprovalTemplate::class);
    }

    /** @return BelongsTo<ApprovalType, $this> */
    public function approvalType(): BelongsTo
    {
        return $this->belongsTo(ApprovalType::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'approval_template_id' => 'integer',
            'approval_type_id' => 'integer',
            'priority' => 'integer',
        ];
    }
}
