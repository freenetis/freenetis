<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\JobReport;
use App\Models\JobReportMaterial;
use App\Models\Material;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobReportMaterial>
 */
class JobReportMaterialFactory extends Factory
{
    /** @var class-string<JobReportMaterial> */
    protected $model = JobReportMaterial::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'material_id' => Material::factory(),
            'job_report_id' => JobReport::factory(),
            'quantity' => Czech::faker()->numberBetween(1, 30),
            'units' => Czech::pick(['ks', 'ks', 'm']),
            'unit_price' => Czech::pick([3, 9.5, 85, 190, 420, 1490]),
        ];
    }
}
