<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Audited;
use Database\Factories\TableViewFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A saved state of one listing (`meta.key`): its filters, search, order, page size and maybe its columns.
 *
 * `definition` carries `v` as the version of its shape, so the shape can change by migration.
 */
class TableView extends Model
{
    /** @use HasFactory<TableViewFactory> */
    use Audited, HasFactory;

    public $timestamps = true;

    protected $table = 'table_views';

    /** @var list<string> */
    protected $fillable = [
        'table',
        'user_id',
        'name',
        'definition',
        'is_public',
        'is_public_default',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<TableViewDefault, $this> */
    public function chosenAsDefault(): HasMany
    {
        return $this->hasMany(TableViewDefault::class);
    }

    /**
     * The reader's own views and the public ones.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $reader): void
    {
        $query->where(static function (Builder $either) use ($reader): void {
            $either->where('user_id', $reader->id)->orWhere('is_public', true);
        });
    }

    public function isOwnedBy(User $reader): bool
    {
        return $this->user_id !== null && $this->user_id === $reader->id;
    }

    public function isVisibleTo(User $reader): bool
    {
        return $this->is_public || $this->isOwnedBy($reader);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'definition' => 'array',
            'is_public' => 'boolean',
            'is_public_default' => 'boolean',
        ];
    }
}
