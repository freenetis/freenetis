<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\ApprovalRule;
use Database\Factories\ApprovalTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalType extends Model
{
    /** @use HasFactory<ApprovalTypeFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'approval_types';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'comment',
        'type',
        'majority_percent',
        'aro_group_id',
        'interval',
        'default_vote',
        'min_suggest_amount',
        'one_vote',
    ];

    /** @return HasMany<ApprovalTemplateItem, $this> */
    public function approvalTemplateItems(): HasMany
    {
        return $this->hasMany(ApprovalTemplateItem::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => ApprovalRule::class,
            'majority_percent' => 'integer',
            'aro_group_id' => 'integer',
            'interval' => 'datetime',
            'default_vote' => 'integer',
            'min_suggest_amount' => 'integer',
            'one_vote' => 'boolean',
        ];
    }
}
