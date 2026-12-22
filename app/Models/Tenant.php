<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Tenants\Queries\TenantMark;
use App\Domain\Tenants\TenantColor;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The boundary of the data: its own network, devices, subjects and settings.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property int $tenant_type_id
 * @property TenantColor $color
 * @property string $short its initials, no other tenant's
 */
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'tenants';

    /** @var list<string> */
    protected $fillable = ['slug', 'name', 'tenant_type_id', 'customer_member_id', 'color', 'short'];

    /** @var array<string, string> */
    protected $casts = ['color' => TenantColor::class];

    protected static function booted(): void
    {
        static::creating(static function (self $tenant): void {
            $mark = new TenantMark;
            $tenant->color ??= $mark->color();
            $tenant->short ??= $mark->free($tenant->name);
        });
    }

    /** @return array{slug: string, name: string, color: string, short: string} what the frontend shows it by */
    public function shown(): array
    {
        return ['slug' => $this->slug, 'name' => $this->name, 'color' => $this->color->value, 'short' => $this->short];
    }

    /** @return BelongsTo<TenantType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(TenantType::class, 'tenant_type_id');
    }
}
