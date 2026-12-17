<?php

declare(strict_types=1);

namespace App\Domain\Backup\Actions;

use App\Domain\Backup\Archive;
use App\Domain\Backup\BackupOptions;
use App\Domain\Backup\BackupResult;
use App\Domain\Backup\DatabaseDump;
use App\Domain\Backup\Manifest;
use App\Domain\Backup\Retention;
use App\Domain\Backup\SchemaVersion;
use App\Support\Version\ProductVersion;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;

/**
 * The database goes first, then the files: a file added meanwhile is a harmless orphan, the other order
 * would archive a record of a file that is not there. `.env` is left out: it holds secrets.
 */
final readonly class CreateBackup
{
    public function __construct(
        private DatabaseDump $database,
        private SchemaVersion $schema,
        private Filesystems $filesystems,
        private Filesystem $disk,
        private Retention $retention,
        private ProductVersion $version,
    ) {}

    public function handle(string $workingDirectory, BackupOptions $options, ?string $out = null): BackupResult
    {
        $this->disk->ensureDirectoryExists($workingDirectory);

        $dump = $workingDirectory.'/'.Archive::DATABASE;
        $this->database->writeTo($dump);

        $name = 'freenetis-'.Carbon::now()->format('Y-m-d-His').'.zip';
        $archivePath = ($out ?? $workingDirectory).'/'.$name;
        $this->disk->ensureDirectoryExists(dirname($archivePath));

        $manifest = $this->write($archivePath, $dump, $options);
        $this->disk->delete($dump);

        return new BackupResult(
            $name,
            (int) $this->disk->size($archivePath),
            $manifest,
            $this->distribute($archivePath, $name, $options),
            $archivePath,
        );
    }

    private function write(string $archivePath, string $dump, BackupOptions $options): Manifest
    {
        $archive = Archive::create($archivePath, $options->password);
        $archive->addFile($dump, Archive::DATABASE);

        $files = $options->includeFiles ? $this->files($archive) : [];

        $manifest = new Manifest(
            createdAt: Carbon::now()->toIso8601String(),
            schemaVersion: $this->schema->last(),
            migrations: $this->schema->count(),
            databaseSha256: (string) hash_file('sha256', $dump),
            databaseBytes: (int) $this->disk->size($dump),
            files: $files,
            appVersion: $this->version->full(),
        );

        $archive->addString(Manifest::NAME, (string) json_encode($manifest->toArray(), JSON_PRETTY_PRINT));
        $archive->close();

        return $manifest;
    }

    /** @return array<string, array{sha256: string, bytes: int}> */
    private function files(Archive $archive): array
    {
        $disk = $this->filesystems->disk('files');
        $described = [];

        foreach ($disk->allFiles() as $path) {
            $full = $disk->path($path);
            $archive->addFile($full, Archive::FILES.$path);
            $described[$path] = [
                'sha256' => (string) hash_file('sha256', $full),
                'bytes' => (int) $disk->size($path),
            ];
        }

        return $described;
    }

    /** @return list<string> */
    private function distribute(string $archivePath, string $name, BackupOptions $options): array
    {
        $sent = [];

        foreach ($options->disks as $diskName) {
            $target = $options->path === '' ? $name : $options->path.'/'.$name;
            $stream = fopen($archivePath, 'rb');

            if ($stream === false) {
                continue;
            }

            $disk = $this->filesystems->disk($diskName);
            $disk->put($target, $stream);
            fclose($stream);

            $sent[] = $diskName.':'.$target;
            $this->retention->prune($disk, $options);
        }

        return $sent;
    }
}
