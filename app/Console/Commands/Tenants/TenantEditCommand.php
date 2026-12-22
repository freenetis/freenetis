<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenants;

use App\Models\Tenant;
use Illuminate\Console\Command;

final class TenantEditCommand extends Command
{
    use FindsTenant;

    protected $signature = 'freenetis:tenant:edit
        {tenant : slug tenanta}
        {--name= : nový název}
        {--slug= : nový slug}
        {--color= : barva: indigo, teal, fuchsia, cyan, violet, lime, slate}
        {--short= : zkratka, 2 až 3 velká písmena nebo číslice}';

    protected $description = 'Změní název, slug, barvu nebo zkratku tenanta.';

    protected $help = <<<'TEXT'
    Odkaz se starým slugem pak otevře všechny organizace: slug se
    nepamatuje. Zkratka se s názvem sama nemění.
    TEXT;

    public function handle(): int
    {
        $tenant = $this->tenant();
        if (! $tenant instanceof Tenant) {
            return self::FAILURE;
        }

        $asked = array_filter(
            array_map($this->text(...), ['name' => 'name', 'slug' => 'slug', 'color' => 'color', 'short' => 'short']),
            static fn (string $value): bool => $value !== '',
        );

        if ($asked === []) {
            $this->error('Zadejte, co změnit: --name, --slug, --color nebo --short.');

            return self::FAILURE;
        }

        if ((isset($asked['slug']) && ! $this->freeSlug($asked['slug'], $tenant))
            || (isset($asked['color']) && ! $this->knownColor($asked['color']))
            || (isset($asked['short']) && ! $this->freeShort($asked['short'], $tenant))) {
            return self::FAILURE;
        }

        $tenant->fill($asked)->save();
        $this->info("Tenant je teď {$tenant->name} pod /t/{$tenant->slug}/, zkratka {$tenant->short}, barva {$tenant->color->value}.");

        return self::SUCCESS;
    }
}
