<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\RequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Request extends Model
{
    /** @use HasFactory<RequestFactory> */
    use HasFactory;

    protected $table = 'requests';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'approval_template_id',
        'type',
        'description',
        'suggest_amount',
        'date',
        'state',
        'comments_thread_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'approval_template_id' => 'integer',
            'type' => 'integer',
            'suggest_amount' => 'decimal:2',
            'date' => 'date',
            'state' => 'integer',
            'comments_thread_id' => 'integer',
        ];
    }
}
