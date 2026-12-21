<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\JobReportMaterialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobReportMaterial extends Model
{
    /** @use HasFactory<JobReportMaterialFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'job_report_materials';

    /** @var list<string> */
    protected $fillable = [
        'material_id',
        'job_report_id',
        'added_by_id',
        'last_edit_by_id',
        'comment',
        'quantity',
        'units',
        'ean',
        'serial_number',
        'part_number',
        'unit_price',
        'create_date',
    ];

    /** @return BelongsTo<User, $this> */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<JobReport, $this> */
    public function jobReport(): BelongsTo
    {
        return $this->belongsTo(JobReport::class);
    }

    /** @return BelongsTo<User, $this> */
    public function lastEditBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Material, $this> */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'material_id' => 'integer',
            'job_report_id' => 'integer',
            'added_by_id' => 'integer',
            'last_edit_by_id' => 'integer',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'create_date' => 'datetime',
        ];
    }
}
