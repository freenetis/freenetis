<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\ActivityRule;
use Database\Factories\MessagesAutomaticalActivationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessagesAutomaticalActivation extends Model
{
    /** @use HasFactory<MessagesAutomaticalActivationFactory> */
    use BelongsToTenant, HasFactory;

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

    /** @return BelongsTo<Message, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'message_id' => 'integer',
            'type' => ActivityRule::class,
            'redirection_enabled' => 'boolean',
            'email_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
        ];
    }
}
