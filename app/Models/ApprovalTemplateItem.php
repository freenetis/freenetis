<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ApprovalTemplateItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApprovalTemplateItem extends Model
{
    /** @use HasFactory<ApprovalTemplateItemFactory> */
    use HasFactory;

    protected $table = 'approval_template_items';

    /** @var list<string> */
    protected $fillable = [
        'approval_template_id',
        'approval_type_id',
        'priority',
    ];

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
