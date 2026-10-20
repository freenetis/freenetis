<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\FileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class File extends Model
{
    /** @use HasFactory<FileFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'files';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'comment',
        'file_id',
        'mime',
        'size',
        'hash',
        'path',
        'created',
        'creator_id',
        'edited',
        'file_category_id',
        'email_queue_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'file_id' => 'integer',
            'size' => 'integer',
            'created' => 'datetime',
            'creator_id' => 'integer',
            'edited' => 'datetime',
            'file_category_id' => 'integer',
            'email_queue_id' => 'integer',
        ];
    }
}
