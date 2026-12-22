<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Schema\EscapedText;
use App\Legacy\Schema\LegacySchema;
use App\Models\Tenant;
use App\Models\TenantType;
use App\Support\Modules\Module;
use Illuminate\Support\Facades\DB;

/**
 * The old installation becomes the first tenant, of the type of an internet provider, named as its title says.
 * The type offers every module; the converted switches of the old installation turn them on and off.
 */
final readonly class FirstTenant
{
    public const string SLUG = 'sdruzeni';

    public const string TYPE = 'Poskytovatel připojení';

    public function ensure(): Tenant
    {
        $type = TenantType::query()->firstOrCreate(['name' => self::TYPE], ['modules' => array_map(
            static fn (Module $module): string => $module->value,
            Module::ofTenants(),
        )]);

        return Tenant::query()->firstOrCreate(
            ['slug' => self::SLUG],
            ['name' => $this->title(), 'tenant_type_id' => $type->id],
        );
    }

    private function title(): string
    {
        $legacy = DB::connection(LegacySchema::CONNECTION);
        if (! $legacy->getSchemaBuilder()->hasTable('config')) {
            return 'Sdružení';
        }

        $title = $legacy->table('config')->where('name', 'title')->value('value');

        return is_string($title) && trim($title) !== '' ? trim(EscapedText::setting('title', $title)) : 'Sdružení';
    }
}
