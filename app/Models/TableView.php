<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Support\Tenancy\Tenancy;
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
 *
 * An own view is its user's in every tenant; a public one belongs to the tenant it was published in and is seen
 * there only.

 *
 * @property int|null $tenant_id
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

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * The reader's own views and the public ones of the tenants read.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $reader): void
    {
        $tenants = app(Tenancy::class)->visible();

        $query->where(static function (Builder $either) use ($reader, $tenants): void {
            $either->where('user_id', $reader->id)->orWhere(static function (Builder $public) use ($tenants): void {
                $public->where('is_public', true)->when($tenants !== null, static fn (Builder $read) => $read->whereIn('tenant_id', $tenants ?? []));
            });
        });
    }

    public function isOwnedBy(User $reader): bool
    {
        return $this->user_id !== null && $this->user_id === $reader->id;
    }

    public function isVisibleTo(User $reader): bool
    {
        $tenants = app(Tenancy::class)->visible();

        return $this->isOwnedBy($reader)
            || ($this->is_public && ($tenants === null || in_array($this->tenant_id, $tenants, true)));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'tenant_id' => 'integer',
            'definition' => 'array',
            'is_public' => 'boolean',
            'is_public_default' => 'boolean',
        ];
    }
}
