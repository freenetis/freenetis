<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SmsMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SmsMessage extends Model
{
    /** @use HasFactory<SmsMessageFactory> */
    use HasFactory;

    protected $table = 'sms_messages';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'sms_message_id',
        'stamp',
        'send_date',
        'text',
        'sender',
        'receiver',
        'driver',
        'type',
        'state',
        'message',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'sms_message_id' => 'integer',
            'stamp' => 'datetime',
            'send_date' => 'datetime',
            'driver' => 'integer',
            'type' => 'boolean',
            'state' => 'integer',
        ];
    }
}
