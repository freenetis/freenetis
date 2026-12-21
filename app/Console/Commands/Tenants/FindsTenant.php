<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenants;

use App\Models\Tenant;

/** A tenant named on the command line by its slug, archived ones too. */
trait FindsTenant
{
    /** Lowercase letters, digits and hyphens, the way the address takes it (`Route::pattern('tenant')`). */
    private const string SLUG = '/^[a-z0-9][a-z0-9-]{0,49}$/';

    private function tenant(): ?Tenant
    {
        $slug = $this->argument('tenant');
        $tenant = is_string($slug) ? Tenant::withTrashed()->where('slug', $slug)->first() : null;

        if (! $tenant instanceof Tenant) {
            $this->error('Takový tenant neexistuje. Tenanty vypíše freenetis:tenant:list.');
        }

        return $tenant;
    }

    private function freeSlug(string $slug, ?Tenant $except = null): bool
    {
        if (preg_match(self::SLUG, $slug) !== 1) {
            $this->error('Slug smí mít jen malá písmena bez diakritiky, číslice a pomlčky, nejvýš 50 znaků.');

            return false;
        }

        $taken = Tenant::withTrashed()->where('slug', $slug)->when($except, static fn ($others) => $others->whereKeyNot($except?->id))->exists();
        if ($taken) {
            $this->error("Slug {$slug} už má jiný tenant.");
        }

        return ! $taken;
    }
}
