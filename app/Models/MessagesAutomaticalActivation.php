<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MessagesAutomaticalActivationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MessagesAutomaticalActivation extends Model
{
    /** @use HasFactory<MessagesAutomaticalActivationFactory> */
    use HasFactory;

    protected $table = 'messages_automatical_activations';

    /** @var list<string> */
    protected $fillable = [
        'message_id',
        'type',
        'attribute',
        'redirection_enabled',
        'email_enabled',
        'sms_enabled',
        'send_activation_to_email',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'message_id' => 'integer',
            'type' => 'integer',
            'redirection_enabled' => 'boolean',
            'email_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
        ];
    }
}
