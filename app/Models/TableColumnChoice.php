<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TableColumnChoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The columns one user added to or hid from one listing (`meta.key`).
 */
class TableColumnChoice extends Model
{
    /** @use HasFactory<TableColumnChoiceFactory> */
    use HasFactory;

    public $timestamps = true;

    protected $table = 'table_column_choices';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'table',
        'choice',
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
            'choice' => 'array',
        ];
    }
}
