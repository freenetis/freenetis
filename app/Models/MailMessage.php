<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MailMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    /** @return BelongsTo<User, $this> */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_id');
    }

    /**
     * Stará verze jim říká `from` a `to`; jako jméno metody by to stínilo
     * `Builder::from()`.
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_id');
    }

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
