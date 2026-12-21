<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\MaterialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    /** @use HasFactory<MaterialFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'materials';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'default_units',
        'ean',
        'serial_number',
        'part_number',
        'default_unit_price',
        'is_default',
    ];

    /** @return HasMany<JobReportMaterial, $this> */
    public function jobReportMaterials(): HasMany
    {
        return $this->hasMany(JobReportMaterial::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'default_unit_price' => 'decimal:2',
            'is_default' => 'boolean',
        ];
    }
}
