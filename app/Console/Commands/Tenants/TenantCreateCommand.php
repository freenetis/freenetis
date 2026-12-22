<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenants;

use App\Domain\Tenants\Queries\TenantMark;
use App\Models\Tenant;
use App\Models\TenantType;
use Illuminate\Console\Command;

final class TenantCreateCommand extends Command
{
    use FindsTenant;

    protected $signature = 'freenetis:tenant:create
        {slug : část adresy /t/{slug}/…}
        {name : název, jak ho uvidí přepínač}
        {--type= : název typu tenanta; bez něj první typ}
        {--color= : barva: indigo, teal, fuchsia, cyan, violet, lime, slate; bez ní první nepoužitá}
        {--short= : zkratka, 2 až 3 velká písmena nebo číslice; bez ní iniciály názvu}';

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
        $type = $this->type();

        if (! $type instanceof TenantType) {
            return self::FAILURE;
        }

        if ($name === '') {
            $this->error('Tenant potřebuje název.');

            return self::FAILURE;
        }

        $mark = new TenantMark;
        $color = $this->text('color');
        $short = $this->text('short') === '' ? $mark->initials($name) : $this->text('short');
        if (! $this->freeSlug($slug) || ($color !== '' && ! $this->knownColor($color)) || ! $this->freeShort($short)) {
            return self::FAILURE;
        }

        $tenant = Tenant::query()->create([
            'slug' => $slug,
            'name' => $name,
            'tenant_type_id' => $type->id,
            'color' => $color === '' ? $mark->color() : $color,
            'short' => $short,
        ]);
        $this->info("Tenant {$name} je založený pod /t/{$slug}/ s typem {$type->name}, zkratka {$tenant->short}, barva {$tenant->color->value}.");

        return self::SUCCESS;
    }

    private function type(): ?TenantType
    {
        $name = $this->option('type');
        $type = is_string($name)
            ? TenantType::query()->where('name', $name)->first()
            : TenantType::query()->orderBy('id')->first();

        if (! $type instanceof TenantType) {
            $this->error(is_string($name) ? "Typ {$name} neexistuje; založí ho freenetis:tenant:type." : 'Není žádný typ tenanta; založí ho freenetis:tenant:type.');
        }

        return $type;
    }
}
