<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\FileCategoriesPermissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FileCategoriesPermission extends Model
{
    /** @use HasFactory<FileCategoriesPermissionFactory> */
    use HasFactory;

    protected $table = 'file_categories_permissions';

    /** @var list<string> */
    protected $fillable = [
        'file_category_id',
        'aro_group_id',
        'edit',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'file_category_id' => 'integer',
            'aro_group_id' => 'integer',
            'edit' => 'boolean',
        ];
    }
}
