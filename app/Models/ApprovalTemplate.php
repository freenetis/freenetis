<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ApprovalTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApprovalTemplate extends Model
{
    /** @use HasFactory<ApprovalTemplateFactory> */
    use HasFactory;

    protected $table = 'approval_templates';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'comment',
        'state',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'state' => 'integer',
        ];
    }
}
