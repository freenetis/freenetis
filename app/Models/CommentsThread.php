<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CommentsThreadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CommentsThread extends Model
{
    /** @use HasFactory<CommentsThreadFactory> */
    use HasFactory;

    protected $table = 'comments_threads';

    /** @var list<string> */
    protected $fillable = [
        'type',
    ];
}
