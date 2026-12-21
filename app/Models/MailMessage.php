<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\MailMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MailMessage extends Model
{
    /** @use HasFactory<MailMessageFactory> */
    use BelongsToTenant, HasFactory;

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
     * Legacy calls these `from` and `to`; as a method name `from` would shadow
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
