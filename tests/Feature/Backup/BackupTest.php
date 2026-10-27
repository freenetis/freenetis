<?php

declare(strict_types=1);

namespace Tests\Feature\Backup;

use App\Domain\Backup\Archive;
use App\Domain\Backup\BackupOptions;
use App\Domain\Backup\BackupResult;
use App\Domain\Backup\CreateBackup;
use App\Domain\Backup\Manifest;
use App\Domain\Backup\RestoreBackup;
use App\Domain\Backup\SchemaVersion;
use App\Domain\Backup\UnreadableArchive;
use App\Models\User;
use App\Support\Version\ProductVersion;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Záloha a obnova (F2.0, kapitola 5.15).
 *
 * Testy jdou proti skutečnému `pg_dump` a `pg_restore` — zálohu, která se
 * neověřila obnovou, nelze považovat za zálohu.
 */
class BackupTest extends TestCase
{
    /**
     * `RefreshDatabase` tu nejde použít: drží kolem testu otevřenou
     * transakci, takže `pg_dump` z druhého spojení vidí prázdnou databázi
     * a `pg_restore --clean` čeká na zámky, které ta transakce drží.
     * Zálohu nejde ověřit uvnitř transakce, kterou zálohuje.
     */
    use DatabaseMigrations;

    private string $work;

    protected function setUp(): void
    {
        parent::setUp();

        $this->work = storage_path('app/backup-test-'.bin2hex(random_bytes(4)));
        Storage::fake('files');
    }

    protected function tearDown(): void
    {
        if (is_dir($this->work)) {
            array_map(unlink(...), glob($this->work.'/*') ?: []);
            rmdir($this->work);
        }

        parent::tearDown();
    }

    private function backup(?BackupOptions $options = null): BackupResult
    {
        return app(CreateBackup::class)->at(
            $this->work,
            $options ?? new BackupOptions(disks: []),
            $this->work,
        );
    }

    public function test_an_archive_says_what_it_holds_and_which_schema_it_came_from(): void
    {
        $result = $this->backup();

        $this->assertFileExists((string) $result->localPath);
        $this->assertSame(app(SchemaVersion::class)->last(), $result->manifest->schemaVersion);
        $this->assertNotSame('', $result->manifest->databaseSha256);
        $this->assertGreaterThan(0, $result->manifest->databaseBytes);
        $this->assertSame(app(ProductVersion::class)->full(), $result->manifest->appVersion);
    }

    /** `.env` nese tajemství a patří do správy serveru, ne do archivu. */
    public function test_the_archive_carries_no_environment_file(): void
    {
        $archive = Archive::open((string) $this->backup()->localPath);

        $this->assertSame([], $archive->entriesUnder('.env'));
        $this->assertNotSame('', $archive->read(Manifest::NAME));
        $archive->close();
    }

    public function test_a_restored_database_holds_what_the_backup_held(): void
    {
        User::factory()->create(['surname' => 'Zálohovaný']);
        $path = (string) $this->backup()->localPath;

        User::query()->forceDelete();
        $this->assertSame(0, User::query()->count());

        $report = app(RestoreBackup::class)->from($path, $this->work);

        $this->assertTrue($report->isClean());
        $this->assertSame(1, User::query()->where('surname', 'Zálohovaný')->count());
    }

    public function test_files_travel_with_their_checksums_and_come_back_the_same(): void
    {
        Storage::disk('files')->put('3f/a9/photo', 'obsah fotky');

        $options = new BackupOptions(disks: [], includeFiles: true);
        $result = $this->backup($options);

        $this->assertArrayHasKey('3f/a9/photo', $result->manifest->files);
        $this->assertSame(hash('sha256', 'obsah fotky'), $result->manifest->files['3f/a9/photo']['sha256']);

        Storage::disk('files')->delete('3f/a9/photo');

        $report = app(RestoreBackup::class)->from((string) $result->localPath, $this->work);

        $this->assertSame(1, $report->restoredFiles);
        $this->assertTrue($report->isClean());
        $this->assertSame('obsah fotky', Storage::disk('files')->get('3f/a9/photo'));
    }

    /**
     * Data nasazená do schématu, které je jinde, neselžou hned — selžou
     * tím, že něco chybí, a pozná se to pozdě.
     */
    public function test_an_archive_from_another_schema_is_refused(): void
    {
        $path = (string) $this->backup()->localPath;

        DB::table('migrations')->insert([
            'migration' => '2099_01_01_000000_something_newer',
            'batch' => 99,
        ]);

        $this->expectException(UnreadableArchive::class);

        app(RestoreBackup::class)->from($path, $this->work);
    }

    public function test_a_tampered_archive_is_refused_before_anything_is_written(): void
    {
        $result = $this->backup();
        $path = (string) $result->localPath;

        $broken = new Manifest(
            createdAt: $result->manifest->createdAt,
            schemaVersion: $result->manifest->schemaVersion,
            migrations: $result->manifest->migrations,
            databaseSha256: str_repeat('0', 64),
            databaseBytes: $result->manifest->databaseBytes,
        );

        $archive = Archive::create($path.'.broken');
        $archive->addFile($this->extracted($path), Archive::DATABASE);
        $archive->addString(Manifest::NAME, (string) json_encode($broken->toArray()));
        $archive->close();

        $this->expectException(UnreadableArchive::class);

        app(RestoreBackup::class)->from($path.'.broken', $this->work);
    }

    private function extracted(string $archivePath): string
    {
        $archive = Archive::open($archivePath);
        $target = $this->work.'/extracted.dump';
        $archive->extract(Archive::DATABASE, $target);
        $archive->close();

        return $target;
    }

    public function test_an_encrypted_archive_needs_its_password(): void
    {
        $result = $this->backup(new BackupOptions(disks: [], password: 'tajné heslo'));

        $this->expectException(UnreadableArchive::class);

        app(RestoreBackup::class)->from((string) $result->localPath, $this->work, 'špatné heslo');
    }
}
