<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TenantType;
use App\Support\Modules\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantType>
 */
class TenantTypeFactory extends Factory
{
    /** @var class-string<TenantType> */
    protected $model = TenantType::class;

    public function offering(Module ...$modules): static
    {
        return $this->state(['modules' => array_map(static fn (Module $module): string => $module->value, $modules)]);
    }

    /** @return array<string, mixed> every module a type may offer */
    public function definition(): array
    {
        return [
            'name' => 'Typ '.$this->faker->unique()->numberBetween(1, 1_000_000),
            'modules' => array_map(static fn (Module $module): string => $module->value, Module::ofTenants()),
        ];
    }
}
