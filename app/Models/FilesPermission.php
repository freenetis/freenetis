<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\FilesPermissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FilesPermission extends Model
{
    /** @use HasFactory<FilesPermissionFactory> */
    use HasFactory;

    protected $table = 'files_permissions';

    /** @var list<string> */
    protected $fillable = [
        'file_id',
        'aro_group_id',
        'edit',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'file_id' => 'integer',
            'aro_group_id' => 'integer',
            'edit' => 'integer',
        ];
    }
}
