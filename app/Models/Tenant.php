<?php

declare(strict_types=1);

namespace App\Models;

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
 */
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'tenants';

    /** @var list<string> */
    protected $fillable = ['slug', 'name', 'tenant_type_id', 'customer_member_id'];

    /** @return BelongsTo<TenantType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(TenantType::class, 'tenant_type_id');
    }
}
