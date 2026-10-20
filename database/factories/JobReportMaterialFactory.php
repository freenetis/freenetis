<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\JobReport;
use App\Models\JobReportMaterial;
use App\Models\Material;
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
            'create_date' => fake()->dateTime(),
        ];
    }
}
