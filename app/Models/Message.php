<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    protected $table = 'messages';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'text',
        'email_text',
        'sms_text',
        'type',
        'self_cancel',
        'ignore_whitelist',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'self_cancel' => 'boolean',
            'ignore_whitelist' => 'boolean',
        ];
    }
}
