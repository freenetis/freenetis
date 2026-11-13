<?php

declare(strict_types=1);

namespace App\Legacy\Files;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Nové úložiště souborů (5.15): privátní disk `files`, jméno podle
 * SHA-256 obsahu, `3f/a9/3fa9c1e5…`. Jméno je zároveň kontrolní součet,
 * tentýž obsah má tentýž klíč (duplicity se sloučí samy) a druhé spuštění
 * vyrobí táž jména, takže přerušený přenos jde dokončit.
 */
final class FileStore
{
    private const int CHUNK = 1 << 20;

    public static function key(string $sha256): string
    {
        return substr($sha256, 0, 2).'/'.substr($sha256, 2, 2).'/'.$sha256;
    }

    public function has(string $key): bool
    {
        return is_file($this->path($key));
    }

    /**
     * Zkopíruje soubor a cestou spočítá oba součty: SHA-1 kvůli ověření proti
     * staré databázi, SHA-256 kvůli jménu. Zapisuje se do dočasného souboru
     * a přejmenuje až po ověření, takže pod klíčem nikdy neleží půlka.
     *
     * @return array{sha1: string, key: string, size: int}
     */
    public function store(string $source): array
    {
        $temporary = $this->path('.incoming-'.bin2hex(random_bytes(8)));

        try {
            [$sha1, $sha256, $size] = $this->copy($source, $temporary);
            $key = self::key($sha256);

            if (! $this->has($key)) {
                $this->verified($temporary, $sha256);
                $this->ensureDirectory(dirname($this->path($key)));
                rename($temporary, $this->path($key));
            }

            return ['sha1' => $sha1, 'key' => $key, 'size' => $size];
        } finally {
            // Po přejmenování tu soubor není; po pádu uprostřed kopie nebo
            // u obsahu, který v úložišti už je, ano — a 5,7 GB přenosu by
            // takových zbytků nasbíralo.
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    /**
     * Zbytky po přerušeném přenosu. Přenosy se nepřekrývají, takže na
     * začátku dalšího běhu nemá co zůstat — a `damaged()` je nevidí,
     * protože k žádnému záznamu nepatří.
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

    /** Velikost uloženého obsahu, nebo `null`, když pod klíčem nic není. */
    public function size(string $key): ?int
    {
        $path = $this->path($key);
        $size = is_file($path) ? filesize($path) : false;

        return $size === false ? null : $size;
    }

    /** Přečte uložený soubor znovu a porovná ho se jménem (5.15, krok 3). */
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
