<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TableViewDefaultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The view one user opens one listing with, their own or a public one.
 */
class TableViewDefault extends Model
{
    /** @use HasFactory<TableViewDefaultFactory> */
    use HasFactory;

    public $timestamps = true;

    protected $table = 'table_view_defaults';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'table',
        'table_view_id',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<TableView, $this> */
    public function view(): BelongsTo
    {
        return $this->belongsTo(TableView::class, 'table_view_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'table_view_id' => 'integer',
        ];
    }
}
