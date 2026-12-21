<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenants;

use App\Models\Tenant;
use Illuminate\Console\Command;

final class TenantRenameCommand extends Command
{
    use FindsTenant;

    protected $signature = 'freenetis:tenant:rename
        {tenant : slug tenanta}
        {--name= : nový název}
        {--slug= : nový slug}';

    protected $description = 'Přejmenuje tenanta nebo mu dá nový slug.';

    protected $help = <<<'TEXT'
    Odkaz se starým slugem pak otevře pohled „Vše“: slug se nepamatuje.
    TEXT;

    public function handle(): int
    {
        $tenant = $this->tenant();
        $name = $this->option('name');
        $slug = $this->option('slug');

        if (! $tenant instanceof Tenant) {
            return self::FAILURE;
        }

        $name = is_string($name) ? trim($name) : null;
        if (($name === null || $name === '') && ! is_string($slug)) {
            $this->error('Zadejte nový název (--name), nebo slug (--slug).');

            return self::FAILURE;
        }

        if (is_string($slug) && ! $this->freeSlug($slug, $tenant)) {
            return self::FAILURE;
        }

        $tenant->fill(array_filter(['name' => $name, 'slug' => $slug], static fn (mixed $value): bool => is_string($value) && $value !== ''))->save();
        $this->info("Tenant je teď {$tenant->name} pod /t/{$tenant->slug}/.");

        return self::SUCCESS;
    }
}
