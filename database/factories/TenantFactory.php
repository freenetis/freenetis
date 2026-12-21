<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\TenantType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /** @var class-string<Tenant> */
    protected $model = Tenant::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $number = $this->faker->unique()->numberBetween(1, 1_000_000);

        return [
            'slug' => 'tenant-'.$number,
            'name' => 'Tenant '.$number,
            'tenant_type_id' => TenantType::factory(),
        ];
    }
}
