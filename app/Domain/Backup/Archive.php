<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use ZipArchive;

/**
 * Archiv zálohy.
 *
 * Šifrování je AES-256 na položku. Je zapínatelné, ale při odesílání
 * mimo server **doporučené**: archiv nese osobní údaje členů i přístupové
 * údaje — totéž, co se našlo v produkčním dumpu (3.9).
 */
final readonly class Archive
{
    public const string DATABASE = 'database.dump';

    public const string FILES = 'files/';

    private function __construct(
        private ZipArchive $zip,
        private ?string $password,
    ) {}

    public static function create(string $path, ?string $password = null): self
    {
        $zip = new ZipArchive;
        $opened = $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($opened !== true) {
            throw new UnreadableArchive("Archiv `{$path}` nejde založit.");
        }

        if ($password !== null) {
            $zip->setPassword($password);
        }

        return new self($zip, $password);
    }

    public static function open(string $path, ?string $password = null): self
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new UnreadableArchive("Archiv `{$path}` nejde otevřít.");
        }

        if ($password !== null) {
            $zip->setPassword($password);
        }

        return new self($zip, $password);
    }

    public function addFile(string $local, string $entry): void
    {
        $this->zip->addFile($local, $entry);
        $this->encrypt($entry);
    }

    public function addString(string $entry, string $contents): void
    {
        $this->zip->addFromString($entry, $contents);
        $this->encrypt($entry);
    }

    public function read(string $entry): string
    {
        $contents = $this->zip->getFromName($entry);

        if ($contents === false) {
            throw new UnreadableArchive("V archivu chybí `{$entry}`.");
        }

        return $contents;
    }

    public function extract(string $entry, string $target): void
    {
        $stream = $this->zip->getStream($entry);

        if ($stream === false) {
            throw new UnreadableArchive("V archivu chybí `{$entry}`.");
        }

        $handle = fopen($target, 'wb');

        if ($handle === false) {
            throw new UnreadableArchive("Do `{$target}` nejde zapsat.");
        }

        stream_copy_to_stream($stream, $handle);
        fclose($handle);
        fclose($stream);
    }

    /** @return list<string> */
    public function entriesUnder(string $prefix): array
    {
        $entries = [];

        for ($index = 0; $index < $this->zip->numFiles; $index++) {
            $name = $this->zip->getNameIndex($index);

            if (is_string($name) && str_starts_with($name, $prefix)) {
                $entries[] = $name;
            }
        }

        return $entries;
    }

    public function close(): void
    {
        $this->zip->close();
    }

    private function encrypt(string $entry): void
    {
        if ($this->password !== null) {
            $this->zip->setEncryptionName($entry, ZipArchive::EM_AES_256);
        }
    }
}
