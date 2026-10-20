<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Iface;
use App\Models\IfacesRelationship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IfacesRelationship>
 */
class IfacesRelationshipFactory extends Factory
{
    /** @var class-string<IfacesRelationship> */
    protected $model = IfacesRelationship::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'parent_iface_id' => Iface::factory(),
            'iface_id' => Iface::factory(),
        ];
    }
}
