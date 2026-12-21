<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenants;

use App\Models\Tenant;
use App\Models\TenantType;
use Illuminate\Console\Command;

final class TenantCreateCommand extends Command
{
    use FindsTenant;

    protected $signature = 'freenetis:tenant:create
        {slug : část adresy /t/{slug}/…}
        {name : název, jak ho uvidí přepínač}
        {--type= : název typu tenanta; bez něj první typ}';

    protected $description = 'Založí tenanta. Jeho nastavení začínají výchozími hodnotami.';

    protected $help = <<<'TEXT'
    Nikdo v novém tenantu zatím nemá roli: přidělí ji
    freenetis:tenant:grant {slug} {login} {role}.
    TEXT;

    public function handle(): int
    {
        $slug = $this->argument('slug');
        $slug = is_string($slug) ? $slug : '';
        $name = $this->argument('name');
        $name = is_string($name) ? trim($name) : '';
        $typeName = $this->option('type');
        $type = is_string($typeName)
            ? TenantType::query()->where('name', $typeName)->first()
            : TenantType::query()->orderBy('id')->first();

        if (! $type instanceof TenantType) {
            $this->error(is_string($typeName) ? "Typ {$typeName} neexistuje; založí ho freenetis:tenant:type." : 'Není žádný typ tenanta; založí ho freenetis:tenant:type.');

            return self::FAILURE;
        }

        if ($name === '' || ! $this->freeSlug($slug)) {
            if ($name === '') {
                $this->error('Tenant potřebuje název.');
            }

            return self::FAILURE;
        }

        Tenant::query()->create(['slug' => $slug, 'name' => $name, 'tenant_type_id' => $type->id]);
        $this->info("Tenant {$name} je založený pod /t/{$slug}/ s typem {$type->name}.");

        return self::SUCCESS;
    }
}
