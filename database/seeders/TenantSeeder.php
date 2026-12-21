<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\TenantType;
use Illuminate\Database\Seeder;

/** The tenant the data of the development machine belongs to. */
class TenantSeeder extends Seeder
{
    public const string SLUG = 'sdruzeni';

    public function run(): void
    {
        $type = TenantType::query()->firstOrCreate(['name' => 'Poskytovatel připojení'], ['modules' => []]);

        Tenant::query()->firstOrCreate(
            ['slug' => self::SLUG],
            ['name' => 'Sdružení', 'tenant_type_id' => $type->id],
        );
    }
}
