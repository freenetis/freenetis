<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserDashboardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rozložení úvodní stránky jednoho uživatele (5.17) — pořadí widgetů
 * a které skryl. Čte a zapisuje ho `App\Domain\Dashboard\DashboardLayout`.
 */
class UserDashboard extends Model
{
    /** @use HasFactory<UserDashboardFactory> */
    use HasFactory;

    public $timestamps = true;

    protected $table = 'user_dashboards';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'layout',
    ];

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
            'layout' => 'array',
        ];
    }
}
