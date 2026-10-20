<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ApprovalTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApprovalType extends Model
{
    /** @use HasFactory<ApprovalTypeFactory> */
    use HasFactory;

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

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'majority_percent' => 'integer',
            'aro_group_id' => 'integer',
            'interval' => 'datetime',
            'default_vote' => 'integer',
            'min_suggest_amount' => 'integer',
            'one_vote' => 'boolean',
        ];
    }
}
