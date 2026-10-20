<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\FileCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FileCategory extends Model
{
    /** @use HasFactory<FileCategoryFactory> */
    use HasFactory;

    protected $table = 'file_categories';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'type',
        'file_category_id',
        'created',
        'creator_id',
        'edited',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'file_category_id' => 'integer',
            'created' => 'datetime',
            'creator_id' => 'integer',
            'edited' => 'datetime',
        ];
    }
}
