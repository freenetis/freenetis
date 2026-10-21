<?php

declare(strict_types=1);

namespace App\Models;

use App\Ui\Grid\Views\ViewKind;
use App\Ui\Grid\Views\ViewVisibility;
use Database\Factories\GridViewFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uložený pohled na grid — filtr, sloupce, řazení a velikost stránky
 * pohromadě (kapitola 5.2.4).
 *
 * `definition` je tentýž objekt, který chodí v URL jako `g[<id>]` a který
 * grid umí přečíst zpátky; nese `v` jako verzi tvaru, takže se dá příště
 * změnit migrací, ne hádáním.
 */
class GridView extends Model
{
    /** @use HasFactory<GridViewFactory> */
    use HasFactory;

    public $timestamps = true;

    protected $table = 'grid_views';

    /** @var list<string> */
    protected $fillable = [
        'grid_id',
        'user_id',
        'name',
        'definition',
        'visibility',
        'kind',
        'is_default',
        'is_org_default',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pohledy, které uživatel smí vidět: vlastní a sdílené.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeVisibleTo(Builder $query, ?int $userId): Builder
    {
        return $query->where(static function (Builder $nested) use ($userId): void {
            $nested->where('user_id', $userId)
                ->orWhere('visibility', ViewVisibility::Shared->value);
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'definition' => 'array',
            'visibility' => ViewVisibility::class,
            'kind' => ViewKind::class,
            'is_default' => 'boolean',
            'is_org_default' => 'boolean',
        ];
    }
}
