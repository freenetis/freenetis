<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MailMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MailMessage extends Model
{
    /** @use HasFactory<MailMessageFactory> */
    use HasFactory;

    protected $table = 'mail_messages';

    /** @var list<string> */
    protected $fillable = [
        'from_id',
        'to_id',
        'subject',
        'body',
        'time',
        'readed',
        'from_deleted',
        'to_deleted',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'from_id' => 'integer',
            'to_id' => 'integer',
            'time' => 'datetime',
            'readed' => 'boolean',
            'from_deleted' => 'boolean',
            'to_deleted' => 'boolean',
        ];
    }
}
