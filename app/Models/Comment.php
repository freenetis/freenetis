<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory;

    protected $table = 'comments';

    /** @var list<string> */
    protected $fillable = [
        'comments_thread_id',
        'user_id',
        'text',
        'datetime',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'comments_thread_id' => 'integer',
            'user_id' => 'integer',
            'datetime' => 'datetime',
        ];
    }
}
