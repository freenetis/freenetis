<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Enums\ApprovalState;
use App\Models\Enums\RequestKind;
use Database\Factories\RequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    /** @return BelongsTo<ApprovalTemplate, $this> */
    public function approvalTemplate(): BelongsTo
    {
        return $this->belongsTo(ApprovalTemplate::class);
    }

    /**
     * Cizí klíč staré verze míří na `comments`
     * (`db_upgrades/upgrade_1.1.0.php:430`), ale sloupec nese vlákno —
     * aplikace ho tak používá (`controllers/requests.php:909`).
     *
     * @return BelongsTo<CommentsThread, $this>
     */
    public function commentsThread(): BelongsTo
    {
        return $this->belongsTo(CommentsThread::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'approval_template_id' => 'integer',
            'type' => RequestKind::class,
            'suggest_amount' => 'decimal:2',
            'date' => 'date:Y-m-d',
            'state' => ApprovalState::class,
            'comments_thread_id' => 'integer',
        ];
    }
}
