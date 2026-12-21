<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TenantTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property list<string> $modules
 */
class TenantType extends Model
{
    /** @use HasFactory<TenantTypeFactory> */
    use HasFactory;

    protected $table = 'tenant_types';

    /** @var list<string> */
    protected $fillable = ['name', 'modules'];

    /** @return HasMany<Tenant, $this> */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['modules' => 'array'];
    }
}
