<?php

declare(strict_types=1);

namespace App\Support\Uploads;

use App\Support\Tenancy\Tenancy;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;

/** A file a setting names by its key on the `files` disk; anything outside the store of the tenant is not there. */
final readonly class TenantFile
{
    public function __construct(private Tenancy $tenancy) {}

    public function read(string $key): ?string
    {
        $tenant = $this->tenancy->current();

        if ($tenant === null || preg_match('#^'.$tenant.'/[\w/-]+(\.\w+)?$#', $key) !== 1) {
            return null;
        }

        try {
            $content = $this->disk()->get($key);
        } catch (FilesystemException) {
            return null;
        }

        return $content === '' ? null : $content;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('files');
    }
}
