<?php

declare(strict_types=1);

namespace App\Legacy\Files;

use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantMissing;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * The new file store: the private disk `files`, names by the tenant and
 * the SHA-256 of the content, `1/3f/a9/3fa9c1e5…`. The name doubles as a
 * checksum, equal content of one tenant gets an equal key (duplicates merge
 * by themselves, never across tenants, so tidying one tenant's content never
 * removes another's) and a second run yields the same names, so an
 * interrupted transfer can be finished.
 */
final readonly class FileStore
{
    private const int CHUNK = 1 << 20;

    public function __construct(private Tenancy $tenancy) {}

    public static function key(int $tenant, string $sha256): string
    {
        return $tenant.'/'.substr($sha256, 0, 2).'/'.substr($sha256, 2, 2).'/'.$sha256;
    }

    public function has(string $key): bool
    {
        return is_file($this->path($key));
    }

    /**
     * Computes both digests while copying: SHA-1 to verify against the legacy
     * database, SHA-256 for the name. The copy goes to a temporary file
     * renamed only after verification, so a key never holds half a file.
     *
     * @return array{sha1: string, key: string, size: int}
     */
    public function store(string $source): array
    {
        $temporary = $this->path('.incoming-'.bin2hex(random_bytes(8)));

        try {
            [$sha1, $sha256, $size] = $this->copy($source, $temporary);
            $key = self::key($this->tenancy->writing() ?? throw TenantMissing::forWrite('file'), $sha256);

            if (! $this->has($key)) {
                $this->verified($temporary, $sha256);
                $this->ensureDirectory(dirname($this->path($key)));
                rename($temporary, $this->path($key));
            }

            return ['sha1' => $sha1, 'key' => $key, 'size' => $size];
        } finally {
            // After a rename the file is gone; after a failure mid-copy or for
            // content already stored it is not, and a 5.7 GB transfer would pile
            // such leftovers up.
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    /**
     * Leftovers of an interrupted transfer. Transfers do not overlap, so
     * nothing should remain when the next run starts, and `damaged()` cannot
     * see them because they belong to no record.
     */
    public function sweep(): int
    {
        $removed = 0;

        foreach (glob($this->path('.incoming-*')) ?: [] as $leftover) {
            if (is_file($leftover) && unlink($leftover)) {
                $removed++;
            }
        }

        return $removed;
    }

    /** The size of the stored content, or null when the key holds nothing. */
    public function size(string $key): ?int
    {
        $path = $this->path($key);
        $size = is_file($path) ? filesize($path) : false;

        return $size === false ? null : $size;
    }

    /** Reads the stored file again and compares it with its name. */
    public function intact(string $key): bool
    {
        return is_file($this->path($key)) && hash_file('sha256', $this->path($key)) === basename($key);
    }

    private function path(string $key): string
    {
        return Storage::disk('files')->path($key);
    }

    /** @return array{string, string, int} */
    private function copy(string $source, string $target): array
    {
        $this->ensureDirectory(dirname($target));
        $in = fopen($source, 'rb');
        $out = fopen($target, 'wb');

        if ($in === false || $out === false) {
            throw new RuntimeException("Soubor {$source} nejde zkopírovat.");
        }

        $sha1 = hash_init('sha1');
        $sha256 = hash_init('sha256');
        $size = 0;

        while (! feof($in) && ($chunk = fread($in, self::CHUNK)) !== false && $chunk !== '') {
            hash_update($sha1, $chunk);
            hash_update($sha256, $chunk);
            $size += strlen($chunk);
            fwrite($out, $chunk);
        }

        fclose($in);
        fclose($out);

        return [hash_final($sha1), hash_final($sha256), $size];
    }

    private function verified(string $path, string $sha256): void
    {
        if (hash_file('sha256', $path) !== $sha256) {
            unlink($path);

            throw new RuntimeException('Zapsaný soubor se neshoduje s přečteným — úložiště nezapisuje spolehlivě.');
        }
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory) && ! mkdir($directory, 0o750, true) && ! is_dir($directory)) {
            throw new RuntimeException("Adresář {$directory} nejde založit.");
        }
    }
}
